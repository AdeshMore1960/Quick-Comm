<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class InvoiceController extends Controller
{
    private function resolveInvoiceForUserByOrderOrInvoiceId($identifier, $userId): ?Invoice
    {
        $identifier = (int) $identifier;

        if ($identifier <= 0) {
            return null;
        }

        $order = Order::where('id', $identifier)->where('user_id', $userId)->first();
        if ($order && $order->invoice) {
            return $order->invoice;
        }

        return Invoice::where('id', $identifier)
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Get invoice for order
     * GET /api/invoices/{orderId}
     */
    public function show($orderId)
    {
        $user = Auth::user();
        $invoice = $this->resolveInvoiceForUserByOrderOrInvoiceId($orderId, $user->id);

        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        // Mark as viewed
        $invoice->markViewed();

        return response()->json($invoice);
    }

    /**
     * Download invoice PDF
     * GET /api/invoices/{orderId}/download
     */
    public function download($orderId)
    {
        $user = Auth::user();
        $invoice = $this->resolveInvoiceForUserByOrderOrInvoiceId($orderId, $user->id);

        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        $order = Order::where('id', $invoice->order_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Order not found for this invoice'], 404);
        }

        $this->generateAndStoreInvoicePdf($invoice, $order);
        $invoice->refresh();

        if (!$invoice->file_path || !file_exists(storage_path($invoice->file_path))) {
            return response()->json([
                'message' => 'Invoice PDF could not be generated right now',
                'invoice_number' => $invoice->invoice_number,
            ], 500);
        }

        return response()->download(
            storage_path($invoice->file_path),
            $invoice->file_name ?? $invoice->invoice_number . '.pdf'
        );
    }

    private function generateAndStoreInvoicePdf(Invoice $invoice, Order $order): void
    {
        $fileName = ($invoice->invoice_number ?: ('invoice-' . $invoice->id)) . '.pdf';
        $relativePath = 'app/invoices/' . $fileName;
        $absolutePath = storage_path($relativePath);

        File::ensureDirectoryExists(dirname($absolutePath));

        $lines = $this->buildInvoiceLines($invoice, $order);
        $pdfBinary = $this->buildBasicPdf($lines);

        file_put_contents($absolutePath, $pdfBinary);

        $invoice->update([
            'file_path' => $relativePath,
            'file_name' => $fileName,
            'status' => in_array($invoice->status, ['draft', null], true) ? 'issued' : $invoice->status,
            'issued_at' => $invoice->issued_at ?: now(),
        ]);
    }

    private function buildInvoiceLines(Invoice $invoice, Order $order): array
    {
        $status = strtolower((string) ($invoice->status ?: 'draft'));
        $statusLabel = strtoupper($status);
        $sealLabel = $this->invoiceSealLabel($status);

        $items = collect($order->items ?? [])->map(function ($item) {
            $name = (string) ($item['name'] ?? 'Item');
            $qty = (int) ($item['quantity'] ?? 1);
            $price = (float) ($item['price'] ?? 0);
            $lineTotal = $qty * $price;

            return sprintf('%s | Qty: %d | Price: %.2f | Total: %.2f', $name, $qty, $price, $lineTotal);
        })->values()->all();

        $baseLines = [
            '========================================',
            'INVOICE SEAL: ' . $sealLabel,
            '========================================',
            'Fast Comm - Invoice',
            'Invoice No: ' . ($invoice->invoice_number ?: 'N/A'),
            'Order ID: #' . $invoice->order_id,
            'Customer: ' . ($order->customer_name ?: 'N/A'),
            'Invoice Date: ' . optional($invoice->invoice_date)->format('Y-m-d'),
            'Status: ' . $statusLabel,
            '----------------------------------------',
            'Items:',
        ];

        if (empty($items)) {
            $items[] = 'No line items available.';
        }

        $summaryLines = [
            '----------------------------------------',
            sprintf('Subtotal: %.2f', (float) $invoice->subtotal),
            sprintf('Discount: %.2f', (float) $invoice->discount_amount),
            sprintf('Shipping: %.2f', (float) $invoice->shipping_fee),
            sprintf('Tax: %.2f', (float) $invoice->tax_amount),
            sprintf('Grand Total: %.2f', (float) $invoice->total_amount),
            '----------------------------------------',
            'Thank you for shopping with Fast Comm.',
        ];

        return array_merge($baseLines, $items, $summaryLines);
    }

    private function invoiceSealLabel(string $status): string
    {
        return match ($status) {
            'draft' => 'DRAFT - NOT FINAL',
            'issued' => 'ISSUED',
            'sent' => 'SENT TO CUSTOMER',
            'viewed' => 'VIEWED BY CUSTOMER',
            'paid' => 'PAID',
            'cancelled' => 'CANCELLED',
            default => strtoupper($status ?: 'draft'),
        };
    }

    private function buildBasicPdf(array $lines): string
    {
        $y = 800;
        $escapedLines = [];

        foreach ($lines as $line) {
            if ($y < 60) {
                break;
            }

            $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $line);
            $escapedLines[] = sprintf('1 0 0 1 50 %d Tm (%s) Tj', $y, $text);
            $y -= 18;
        }

        $stream = "BT\n/F1 11 Tf\n" . implode("\n", $escapedLines) . "\nET";
        $length = strlen($stream);

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[] = "5 0 obj\n<< /Length {$length} >>\nstream\n{$stream}\nendstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    /**
     * List user invoices
     * GET /api/invoices
     */
    public function index()
    {
        $user = Auth::user();
        $invoices = Invoice::where('user_id', $user->id)
            ->orderByDesc('invoice_date')
            ->paginate(20);

        return response()->json($invoices);
    }

    /**
     * Admin: Get all invoices
     * GET /admin/invoices
     */
    public function adminList(Request $request)
    {
        $query = Invoice::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->whereDate('invoice_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('invoice_date', '<=', $request->date_to);
        }

        $invoices = $query->orderByDesc('invoice_date')->paginate(50);

        return response()->json($invoices);
    }

    /**
     * Admin: Mark invoice as sent
     * PUT /admin/invoices/{id}/send
     */
    public function markSent($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->markSent();

        return response()->json([
            'message' => 'Invoice marked as sent',
            'invoice' => $invoice,
        ]);
    }

    /**
     * Admin: Mark invoice as paid
     * PUT /admin/invoices/{id}/mark-paid
     */
    public function markPaid($id)
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->markPaid();

        return response()->json([
            'message' => 'Invoice marked as paid',
            'invoice' => $invoice,
        ]);
    }
}
