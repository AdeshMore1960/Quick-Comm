# Manual Full-System Test Report

Date: 2026-06-10
Environment: Local API at http://127.0.0.1:8000
Method: Live manual API execution with role-based accounts (admin, seller, user)

## Test Accounts Used
- Admin: admin@example.com
- Seller: seller@example.com
- Existing user: user@example.com
- Newly registered user: manual.20260610010755@example.com

## Coverage Summary
- Register: PASS
- Login: PASS (admin, seller, new user)
- Product browse: PASS
- Cart operations: PASS
- Coupons (public list + validate + admin CRUD): PASS
- Checkout: PASS
- Payment initiation (Razorpay): PASS
- Payment process (COD): PASS
- User order history: PASS
- Seller actions (dashboard, create/list product request): PASS
- Admin actions (dashboard, list/approve product request, list/update orders): PASS
- Seller application flow (apply + admin approve + role transition): PASS

## Executed Test Results
1. Public product listing
- PASS: product_id=2

2. Authentication
- PASS: admin login role=admin
- PASS: seller login role=seller
- PASS: new user registration and token issued
- PASS: re-login after seller approval role=seller

3. Coupon flow
- PASS: admin created coupon code=MANUAL010755 (id=4)
- PASS: coupon validation discount=50 final=1609.17
- PASS: public coupons endpoint reachable (count=3)
- PASS: admin updated coupon discount=45.00
- PASS: admin deleted coupon

4. Cart, checkout, payment
- PASS: add to cart cart_item_id=31
- PASS: cart total=1659.17
- PASS: checkout created order_id=13 total=1609.17
- PASS: Razorpay initiate returned order_SzeQDmqqquOnpn
- PASS: COD payment accepted (payment_status=pending, method=cod)
- PASS: user order history includes order_id=13

5. Seller actions
- PASS: seller dashboard accessible
- PASS: seller created product request id=8
- PASS: seller list requests includes request
- PASS: newly approved seller account can access /api/seller/orders

6. Admin actions
- PASS: admin dashboard accessible (users=44, orders=13)
- PASS: admin list product requests (count=8)
- PASS: admin approved seller product request id=8
- PASS: admin list orders includes test order_id=13
- PASS: admin updated order status to processing

7. Seller application lifecycle
- PASS: new user applied as seller (status=pending)
- PASS: admin found application id=44
- PASS: admin approved application
- PASS: user role changed to seller on next login

## Notes
- COD path is fully testable and passed.
- Razorpay online-payment initiation passed with a real gateway order ID.
- Full card/UPI capture verification requires completing hosted checkout + callback signature from gateway UI flow.

## Overall Verdict
PASS: Core end-to-end platform flows are functioning for register/login, shopping/order lifecycle, coupons, seller workflows, and admin operations.

---

## Frontend Form-Level UI Pass (Browser Click-through)

Date: 2026-06-10
Scope: Register, Login, Products, Cart, Checkout, Payment, Coupons (UI only)
Execution mode: Live browser interactions on SPA routes

### UI Account Used
- Newly registered via UI: ui.manual.202606100110@example.com

### UI Test Results
1. Register page (`/register`)
- PASS: Filled name/email/password/confirm password and submitted.
- PASS: Registration completed and redirected to login page.

2. Login page (`/login`)
- PASS: Logged in with the newly created UI account.
- PASS: Redirected to products page after successful sign-in.

3. Products page (`/products`)
- PASS: Product catalog loaded (multi-card grid visible).
- PASS: Clicked Add to cart on product "Eyeshadow Palette with Mirror".
- PASS: Success toast displayed ("added to cart").

4. Cart page (`/cart`)
- PASS: Cart displayed added item and correct summary.
- PASS: Proceed to Checkout button worked.

5. Checkout page (`/checkout`)
- PASS: Billing form loaded with user prefill.
- PASS: Entered required fields (phone, postal code, address).
- PASS: Place Order submitted and redirected to payment route with orderId.

6. Payment page (`/payment?orderId=14`)
- PASS: Payment options rendered (Card, UPI, COD).
- PASS: Selected Cash on Delivery.
- PASS: Clicked Pay; success message shown.
- PASS: Auto-redirected to My Orders page.

7. Orders page (`/orders`)
- PASS: New order visible in list (Order #14).
- PASS: Payment method shown as COD and status reflected in UI.

8. Coupons page (`/coupons`)
- PASS: Coupon list loaded in UI (SAVE10, MANUAL010536).
- PASS: Negative validation path verified:
	- WELCOME10 + order total 1000 -> "Coupon not found".
- PASS: Business-rule validation path verified:
	- SAVE10 + order total 2500 -> "This coupon is not applicable to items in your cart".
- PASS: Successful validation path verified:
	- MANUAL010536 + order total 2500 -> valid, discount shown (50), final total shown (2450).

### UI Observation
- Minor navigation interaction issue observed in automated browser clicking:
	- Header nav links on some pages intermittently reported click interception by main content overlays.
	- Functional workaround used during test: direct route navigation and alternate clickable links.
	- This appears to be a UI layering/pointer-events behavior, not an API/backend failure.

### Frontend Pass Verdict
PASS: Form-level frontend flows are working end-to-end for register, login, cart, checkout, payment (COD), and coupon validation scenarios.

---

## Admin Frontend UI Pass (Browser Click-through)

Date: 2026-06-10
Scope: Admin login and core admin modules (dashboard, products, orders, users, seller applications, returns, invoices, coupons)
Execution mode: Live browser interactions on admin routes

### Admin Account Used
- admin@example.com

### Admin UI Test Results
1. Admin authentication
- PASS: Login with admin credentials redirected to `/admin/dashboard`.
- PASS: Admin sidebar and module navigation rendered after login.

2. Admin dashboard (`/admin/dashboard`)
- PASS: KPI cards loaded (orders, products, users, revenue).
- PASS: Quick action links visible and clickable.

3. Products management (`/admin/products`)
- PASS: Product table loaded with rows, Edit/Delete actions visible.
- PASS: Add New Product and Refresh controls rendered.

4. Orders management (`/admin/orders`)
- PASS: Orders table loaded with status and totals.
- PASS: Opened order details modal for Order #14.
- PASS: Search filter verified using `ui.manual.202606100110@example.com` (table narrowed correctly).

5. Users management (`/admin/users`)
- PASS: Users table loaded with role/status badges and action buttons.
- PASS: Search filter verified for UI user email; matching user row returned.

6. Seller applications (`/admin/seller-applications`)
- PASS: Applications list loaded with counts (all/pending/approved/rejected).
- PASS: Review buttons visible for pending applications.

7. Returns management (`/admin/returns`)
- PASS: Returns table loaded with lifecycle statuses and View actions.
- PASS: Status summary chips and filters rendered.

8. Invoices management (`/admin/invoices`)
- PASS: Invoice table loaded with status chips and action buttons.
- PASS: Admin action verified by clicking `Mark Sent` on first invoice; counts refreshed and Sent total updated.

### Admin UI Findings / Risks
- HIGH: Admin session/route stability issue observed intermittently.
	- After successful admin access, navigating to some admin routes (notably `/admin/coupons`, occasionally `/admin/dashboard`) sometimes rendered the public shell with empty main content instead of the admin layout.
	- This behavior suggests a role/auth state mismatch or router-guard/session cache issue in the SPA.
	- Impact: Admin may appear logged in but cannot reliably access protected admin pages.

- MEDIUM: Some click actions via automated browser tooling intermittently failed when using stale element references after route changes.
	- Workaround used: direct route navigation and refreshed selectors.
	- Impact is mainly on automation stability, not necessarily end-user manual clicking.

### Admin Frontend Verdict
PARTIAL PASS: Most admin modules and core admin UI actions are working, but there is a significant intermittent admin route/session issue that should be fixed before relying on admin frontend flows in production.

---

## Focused Debug Pass: Admin Route/Session Instability

Date: 2026-06-10
Objective: Identify probable root causes for intermittent admin route fallback (public shell or empty main area while navigating admin pages).

### Most Likely Root Causes
1. In-memory auth user cache is not tied to the active token.
- In `auth.js`, `resolveUser()` returns cached `_user` immediately when present, without validating that the token in localStorage is still the same token that produced `_user`.
- File location: resources/js/auth.js

2. Logout paths bypass centralized auth state reset.
- `AdminSidebar`, `SellerSidebar`, and user `Profile` logout handlers remove localStorage keys directly but do not call `clearUser()` from `auth.js`.
- That leaves stale in-memory auth state possible in the same SPA runtime.
- File locations:
	- resources/js/components/AdminSidebar.vue
	- resources/js/components/SellerSidebar.vue
	- resources/js/pages/user/Profile.vue

3. Role guard uses cached user but does not force refresh on role-protected transitions.
- Router guard depends on `resolveUser(api)` and assumes cache validity.
- If in-memory user becomes stale relative to token/session changes, admin guard decisions can be inconsistent.
- File location: resources/js/router.js

### Why This Matches Observed Behavior
- Intermittent nature fits cache/session desynchronization rather than deterministic route config issues.
- Admin routes are correctly defined and mount properly after fresh login, but sometimes degrade after route/session transitions.
- The public shell rendering indicates app-level route state mismatch, consistent with stale auth state influencing navigation outcomes.

### Recommended Fix Plan
1. Token-bound auth cache in `auth.js`.
- Track the token used to populate `_user` and invalidate cache if token changes.

2. Centralize logout.
- Replace direct localStorage clears in sidebars/profile with `clearUser()` and then route push.

3. Guard hardening.
- In `router.beforeEach`, for `requiresAdmin`/`requiresSeller`, verify role against fresh profile when token changed or cache is missing.

4. Optional resilience improvement.
- Add a global router error hook to capture and report navigation/render failures for admin routes.

### Confidence
- High confidence on root causes #1 and #2.
- Medium confidence on #3 interaction effects (depends on exact reproduction timing and tab/session transitions).

---

## Post-Fix Implementation + Verification

Date: 2026-06-10
Scope: Token-bound auth cache, centralized logout state reset, route-guard hardening, and targeted admin regression pass.

### Code Changes Applied
1. Token-bound cache invalidation
- Updated `resources/js/auth.js`:
	- Added `_userToken` tracking.
	- `setUser()` now snapshots current token.
	- `resolveUser()` now invalidates cache on token mismatch.
	- Added optional `{ force: true }` refresh behavior.
	- `clearUser()` now clears token, user, and role consistently.

2. Centralized logout state reset
- Updated logout handlers to call `clearUser()` instead of directly mutating localStorage:
	- `resources/js/components/AdminSidebar.vue`
	- `resources/js/components/SellerSidebar.vue`
	- `resources/js/pages/user/Profile.vue`

3. Guard hardening on role-protected routes
- Updated `resources/js/router.js`:
	- Role-protected checks now call `resolveUser(api, { force: true })`.
	- Guard uses return-based redirects for deterministic handling.

### Targeted Browser Re-Test Results
1. Admin login + navigation
- PASS: Login as `admin@example.com` reached `/admin/dashboard`.
- PASS: Navigation between `/admin/dashboard` and `/admin/coupons` rendered correctly.

2. Admin logout + protected route access
- PASS: Logout from admin sidebar redirected to `/login`.
- PASS: Direct navigation to `/admin/dashboard` after logout redirected to `/login?redirect=/admin/dashboard`.

3. Seller access to admin route (role guard)
- PASS: Login as `seller@example.com` reached `/seller/dashboard`.
- PASS: Navigating to `/admin/dashboard` redirected away from admin view to `/` (non-admin fallback), preventing admin module rendering.

### Post-Fix Verdict
PASS (targeted): The previously identified auth/session desynchronization risks have been mitigated by token-bound caching and centralized logout clearing. Targeted admin route/session regression checks now behave as expected.
