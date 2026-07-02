<template>
  <div class="admin-layout">
    <AdminSidebar />
    <div class="main-content">
      <AdminHeader title="Catalog Taxonomy" subtitle="Shape how products are grouped, filtered, and discovered across the storefront." />

      <div class="page-body">
        <div v-if="error" class="alert alert-error">{{ error }}</div>
        <div v-if="success" class="alert alert-success">{{ success }}</div>

        <section class="hero-panel">
          <div>
            <p class="eyebrow">Taxonomy Control Center</p>
            <h2>Keep the catalog structure clean and searchable.</h2>
            <p class="hero-copy">
              Create categories, define subcategory specs, and control what stays visible to the product team.
            </p>
          </div>

          <div class="metric-grid">
            <article class="metric-card">
              <span class="metric-label">Categories</span>
              <strong>{{ stats.categories }}</strong>
              <small>{{ stats.activeCategories }} active</small>
            </article>
            <article class="metric-card">
              <span class="metric-label">Subcategories</span>
              <strong>{{ stats.subcategories }}</strong>
              <small>{{ stats.activeSubcategories }} active</small>
            </article>
            <article class="metric-card accent-card">
              <span class="metric-label">Spec Fields</span>
              <strong>{{ stats.specifications }}</strong>
              <small>Across all subcategories</small>
            </article>
          </div>
        </section>

        <section class="panel">
          <div class="panel-head toolbar-head">
            <div>
              <h3>Category Library</h3>
              <p class="panel-copy">Filter by name, specs, or status before making edits.</p>
            </div>

            <div class="toolbar-actions">
              <input
                v-model.trim="searchQuery"
                type="text"
                class="search-input"
                placeholder="Search categories, subcategories, or specs"
              />
              <select v-model="statusFilter" class="filter-select">
                <option value="all">All statuses</option>
                <option value="active">Active only</option>
                <option value="inactive">Inactive only</option>
              </select>
              <button class="btn btn-primary" type="button" @click="openAddCategoryModal">+ Add Category</button>
              <button class="btn btn-ghost" type="button" :disabled="loading" @click="fetchTaxonomy">
                {{ loading ? 'Refreshing...' : 'Refresh' }}
              </button>
            </div>
          </div>

          <div v-if="loading" class="state state-panel">Loading taxonomy...</div>

          <div v-else-if="filteredCategories.length" class="category-list">
            <article v-for="category in filteredCategories" :key="category.id" class="category-card">
              <div class="category-head">
                <div class="category-main">
                  <div class="category-title-row">
                    <div>
                      <h4 class="category-name-display">{{ category.name }}</h4>
                      <span class="entity-id">Category #{{ category.id }}</span>
                    </div>
                    <span :class="['status-pill', category.is_active ? 'is-active' : 'is-inactive']">
                      {{ category.is_active ? 'Active' : 'Inactive' }}
                    </span>
                  </div>

                  <div class="category-meta">
                    <span>{{ category.subcategories.length }} subcategories</span>
                    <span>{{ countCategorySpecs(category) }} spec fields</span>
                  </div>
                </div>

                <div class="actions">
                  <button class="btn btn-primary" type="button" :disabled="saving" @click="openEditCategoryModal(category)">Edit</button>
                  <button class="btn btn-danger" type="button" :disabled="saving" @click="deleteCategory(category.id)">Delete</button>
                </div>
              </div>

              <div class="subcategory-block">
                <div class="sub-head">
                  <div>
                    <h4>Subcategories</h4>
                    <p class="panel-copy">Add structure and reusable specification labels under this category.</p>
                  </div>
                  <button class="btn btn-primary" type="button" @click="openAddSubcategoryModal(category.id)">+ Add Subcategory</button>
                </div>

                <div v-if="category.subcategories?.length" class="sub-grid">
                  <article v-for="sub in category.subcategories" :key="sub.id" class="sub-card">
                    <div class="sub-card-head">
                      <div>
                        <h5 class="sub-name-display">{{ sub.name }}</h5>
                        <span class="entity-id">Subcategory #{{ sub.id }}</span>
                      </div>
                      <span :class="['status-pill', sub.is_active ? 'is-active' : 'is-inactive']">
                        {{ sub.is_active ? 'Active' : 'Inactive' }}
                      </span>
                    </div>

                    <div v-if="sub.specifications?.length" class="chip-row">
                      <span v-for="spec in sub.specifications" :key="`${sub.id}-${spec}`" class="spec-chip">{{ spec }}</span>
                    </div>
                    <div v-else class="chip-row">
                      <span class="spec-chip muted-chip">No spec fields</span>
                    </div>

                    <div class="actions">
                      <button class="btn btn-primary" type="button" :disabled="saving" @click="openEditSubcategoryModal(sub, category.id)">Edit</button>
                      <button class="btn btn-danger" type="button" :disabled="saving" @click="deleteSubcategory(sub.id)">Delete</button>
                    </div>
                  </article>
                </div>

                <p v-else class="state">No subcategories yet.</p>
              </div>
            </article>
          </div>

          <div v-else class="state state-panel">No taxonomy entries match the current filters.</div>
        </section>

        <!-- Add Category Modal -->
        <div v-if="showAddCategoryModal" class="modal-overlay" @click.self="closeAddCategoryModal">
          <div class="modal-dialog">
            <div class="modal-header">
              <h3>Add Category</h3>
              <button type="button" class="modal-close" @click="closeAddCategoryModal">&times;</button>
            </div>

            <form class="modal-form" @submit.prevent="createCategory">
              <div class="form-group">
                <label>Category Name *</label>
                <input v-model.trim="newCategory.name" type="text" placeholder="Enter category name" required />
              </div>

              <div class="form-group">
                <label>Sort Order</label>
                <input v-model.number="newCategory.sort_order" type="number" min="0" placeholder="0" />
              </div>

              <div class="form-group checkbox-group">
                <label class="toggle-label">
                  <input v-model="newCategory.is_active" type="checkbox" />
                  <span>Make this category active and visible</span>
                </label>
              </div>

              <div class="modal-actions">
                <button type="button" class="btn btn-ghost" @click="closeAddCategoryModal">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">Create Category</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Edit Category Modal -->
        <div v-if="showEditCategoryModal && editingCategory" class="modal-overlay" @click.self="closeEditCategoryModal">
          <div class="modal-dialog">
            <div class="modal-header">
              <h3>Edit Category</h3>
              <button type="button" class="modal-close" @click="closeEditCategoryModal">&times;</button>
            </div>

            <form class="modal-form" @submit.prevent="submitEditCategory">
              <div class="form-group">
                <label>Category Name *</label>
                <input v-model.trim="editingCategory.name" type="text" placeholder="Enter category name" required />
              </div>

              <div class="form-group">
                <label>Sort Order</label>
                <input v-model.number="editingCategory.sort_order" type="number" min="0" placeholder="0" />
              </div>

              <div class="form-group checkbox-group">
                <label class="toggle-label">
                  <input v-model="editingCategory.is_active" type="checkbox" />
                  <span>Make this category active and visible</span>
                </label>
              </div>

              <div class="modal-actions">
                <button type="button" class="btn btn-ghost" @click="closeEditCategoryModal">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">Save Changes</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Add Subcategory Modal -->
        <div v-if="showAddSubcategoryModal" class="modal-overlay" @click.self="closeAddSubcategoryModal">
          <div class="modal-dialog">
            <div class="modal-header">
              <h3>Add Subcategory</h3>
              <button type="button" class="modal-close" @click="closeAddSubcategoryModal">&times;</button>
            </div>

            <form class="modal-form" @submit.prevent="createSubcategory(editingCategoryId)">
              <div class="form-group">
                <label>Subcategory Name *</label>
                <input v-model.trim="subFormFor(editingCategoryId).name" type="text" placeholder="Enter subcategory name" required />
              </div>

              <div class="form-group">
                <label>Specification Fields</label>
                <input
                  v-model.trim="subFormFor(editingCategoryId).specs"
                  type="text"
                  placeholder="e.g., RAM, Storage, Color (comma separated)"
                />
                <small>Enter specification names separated by commas. These will appear as product attributes.</small>
              </div>

              <div class="form-group">
                <label>Sort Order</label>
                <input v-model.number="subFormFor(editingCategoryId).sort_order" type="number" min="0" placeholder="0" />
              </div>

              <div class="form-group checkbox-group">
                <label class="toggle-label">
                  <input v-model="subFormFor(editingCategoryId).is_active" type="checkbox" />
                  <span>Make this subcategory active and visible</span>
                </label>
              </div>

              <div class="modal-actions">
                <button type="button" class="btn btn-ghost" @click="closeAddSubcategoryModal">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">Create Subcategory</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Edit Subcategory Modal -->
        <div v-if="showEditSubcategoryModal && editingSubcategory" class="modal-overlay" @click.self="closeEditSubcategoryModal">
          <div class="modal-dialog">
            <div class="modal-header">
              <h3>Edit Subcategory</h3>
              <button type="button" class="modal-close" @click="closeEditSubcategoryModal">&times;</button>
            </div>

            <form class="modal-form" @submit.prevent="submitEditSubcategory">
              <div class="form-group">
                <label>Subcategory Name *</label>
                <input v-model.trim="editingSubcategory.name" type="text" placeholder="Enter subcategory name" required />
              </div>

              <div class="form-group">
                <label>Specification Fields</label>
                <input
                  :value="specListToText(editingSubcategory.specifications)"
                  type="text"
                  placeholder="e.g., RAM, Storage, Color (comma separated)"
                  @input="onSubSpecInput(editingSubcategory, $event.target.value)"
                />
                <small>Enter specification names separated by commas. These will appear as product attributes.</small>
              </div>

              <div class="form-group">
                <label>Sort Order</label>
                <input v-model.number="editingSubcategory.sort_order" type="number" min="0" placeholder="0" />
              </div>

              <div class="form-group checkbox-group">
                <label class="toggle-label">
                  <input v-model="editingSubcategory.is_active" type="checkbox" />
                  <span>Make this subcategory active and visible</span>
                </label>
              </div>

              <div class="modal-actions">
                <button type="button" class="btn btn-ghost" @click="closeEditSubcategoryModal">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">Save Changes</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import AdminSidebar from '@/components/AdminSidebar.vue'
import AdminHeader from '@/components/AdminHeader.vue'
import api from '../../axios'

export default {
  name: 'AdminTaxonomy',
  components: { AdminSidebar, AdminHeader },
  data() {
    return {
      loading: false,
      saving: false,
      error: '',
      success: '',
      categories: [],
      newCategory: {
        name: '',
        sort_order: 0,
        is_active: true,
      },
      newSubByCategory: {},
      searchQuery: '',
      statusFilter: 'all',
      showAddCategoryModal: false,
      showEditCategoryModal: false,
      showAddSubcategoryModal: false,
      showEditSubcategoryModal: false,
      editingCategory: null,
      editingSubcategory: null,
      editingCategoryId: null,
    }
  },
  computed: {
    stats() {
      const categories = this.categories.length
      const activeCategories = this.categories.filter((category) => category.is_active).length
      const subcategories = this.categories.reduce((total, category) => total + category.subcategories.length, 0)
      const activeSubcategories = this.categories.reduce(
        (total, category) => total + category.subcategories.filter((sub) => sub.is_active).length,
        0,
      )
      const specifications = this.categories.reduce(
        (total, category) =>
          total + category.subcategories.reduce((subTotal, sub) => subTotal + sub.specifications.length, 0),
        0,
      )

      return {
        categories,
        activeCategories,
        subcategories,
        activeSubcategories,
        specifications,
      }
    },
    filteredCategories() {
      const query = this.searchQuery.trim().toLowerCase()

      return this.categories.filter((category) => {
        const matchesStatus =
          this.statusFilter === 'all'
            ? true
            : this.statusFilter === 'active'
              ? category.is_active
              : !category.is_active

        if (!matchesStatus) {
          return false
        }

        if (!query) {
          return true
        }

        const categoryMatches = [category.name, category.slug]
          .filter(Boolean)
          .some((value) => String(value).toLowerCase().includes(query))

        const subcategoryMatches = category.subcategories.some((sub) => {
          const haystack = [sub.name, sub.slug, ...(Array.isArray(sub.specifications) ? sub.specifications : [])]
          return haystack.filter(Boolean).some((value) => String(value).toLowerCase().includes(query))
        })

        return categoryMatches || subcategoryMatches
      })
    },
  },
  mounted() {
    this.fetchTaxonomy()
  },
  methods: {
    emptySubForm() {
      return { name: '', specs: '', sort_order: 0, is_active: true }
    },
    initSubForm(categoryId) {
      if (!this.newSubByCategory[categoryId]) {
        this.newSubByCategory[categoryId] = this.emptySubForm()
      }
    },
    subFormFor(categoryId) {
      this.initSubForm(categoryId)
      return this.newSubByCategory[categoryId]
    },
    setMessage(type, message) {
      this.error = type === 'error' ? message : ''
      this.success = type === 'success' ? message : ''
    },
    normalizeSpecs(specsText) {
      return String(specsText || '')
        .split(',')
        .map((item) => item.trim())
        .filter(Boolean)
    },
    specListToText(specs) {
      return Array.isArray(specs) ? specs.join(', ') : ''
    },
    normalizeCategory(category) {
      return {
        ...category,
        is_active: Boolean(category.is_active),
        subcategories: Array.isArray(category.subcategories)
          ? category.subcategories.map((sub) => ({
              ...sub,
              is_active: Boolean(sub.is_active),
              specifications: Array.isArray(sub.specifications) ? sub.specifications : [],
            }))
          : [],
      }
    },
    countCategorySpecs(category) {
      return category.subcategories.reduce((total, sub) => total + sub.specifications.length, 0)
    },
    onSubSpecInput(sub, value) {
      sub.specifications = this.normalizeSpecs(value)
    },
    async fetchTaxonomy() {
      this.loading = true
      this.setMessage('', '')
      try {
        const res = await api.get('/admin/categories')
        const rows = Array.isArray(res.data) ? res.data : []
        this.categories = rows.map((category) => this.normalizeCategory(category))

        this.categories.forEach((cat) => this.initSubForm(cat.id))
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Failed to load taxonomy.')
      } finally {
        this.loading = false
      }
    },
    async createCategory() {
      this.saving = true
      this.setMessage('', '')
      try {
        await api.post('/admin/categories', {
          name: this.newCategory.name,
          sort_order: Number(this.newCategory.sort_order || 0),
          is_active: Boolean(this.newCategory.is_active),
        })
        this.closeAddCategoryModal()
        await this.fetchTaxonomy()
        this.setMessage('success', 'Category created.')
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Unable to create category.')
      } finally {
        this.saving = false
      }
    },
    async deleteCategory(categoryId) {
      if (!confirm('Delete this category?')) return
      this.saving = true
      this.setMessage('', '')
      try {
        await api.delete(`/admin/categories/${categoryId}`)
        await this.fetchTaxonomy()
        this.setMessage('success', 'Category deleted.')
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Unable to delete category.')
      } finally {
        this.saving = false
      }
    },
    async createSubcategory(categoryId) {
      this.saving = true
      this.setMessage('', '')
      try {
        const form = this.newSubByCategory[categoryId] || this.emptySubForm()
        await api.post(`/admin/categories/${categoryId}/subcategories`, {
          name: form.name,
          specifications: this.normalizeSpecs(form.specs),
          sort_order: Number(form.sort_order || 0),
          is_active: Boolean(form.is_active),
        })
        this.closeAddSubcategoryModal()
        await this.fetchTaxonomy()
        this.setMessage('success', 'Subcategory created.')
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Unable to create subcategory.')
      } finally {
        this.saving = false
      }
    },
    async deleteSubcategory(subcategoryId) {
      if (!confirm('Delete this subcategory?')) return
      this.saving = true
      this.setMessage('', '')
      try {
        await api.delete(`/admin/subcategories/${subcategoryId}`)
        await this.fetchTaxonomy()
        this.setMessage('success', 'Subcategory deleted.')
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Unable to delete subcategory.')
      } finally {
        this.saving = false
      }
    },
    openAddCategoryModal() {
      this.newCategory = { name: '', sort_order: 0, is_active: true }
      this.showAddCategoryModal = true
    },
    closeAddCategoryModal() {
      this.showAddCategoryModal = false
      this.newCategory = { name: '', sort_order: 0, is_active: true }
    },
    openEditCategoryModal(category) {
      this.editingCategory = JSON.parse(JSON.stringify(category))
      this.showEditCategoryModal = true
    },
    closeEditCategoryModal() {
      this.showEditCategoryModal = false
      this.editingCategory = null
    },
    async submitEditCategory() {
      if (!this.editingCategory) return
      this.saving = true
      this.setMessage('', '')
      try {
        await api.put(`/admin/categories/${this.editingCategory.id}`, {
          name: this.editingCategory.name,
          sort_order: Number(this.editingCategory.sort_order || 0),
          is_active: Boolean(this.editingCategory.is_active),
        })
        this.closeEditCategoryModal()
        await this.fetchTaxonomy()
        this.setMessage('success', 'Category updated.')
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Unable to update category.')
      } finally {
        this.saving = false
      }
    },
    openAddSubcategoryModal(categoryId) {
      this.editingCategoryId = categoryId
      this.initSubForm(categoryId)
      this.showAddSubcategoryModal = true
    },
    closeAddSubcategoryModal() {
      this.showAddSubcategoryModal = false
      this.editingCategoryId = null
    },
    openEditSubcategoryModal(subcategory, categoryId) {
      this.editingSubcategory = JSON.parse(JSON.stringify(subcategory))
      this.editingCategoryId = categoryId
      this.showEditSubcategoryModal = true
    },
    closeEditSubcategoryModal() {
      this.showEditSubcategoryModal = false
      this.editingSubcategory = null
      this.editingCategoryId = null
    },
    async submitEditSubcategory() {
      if (!this.editingSubcategory) return
      this.saving = true
      this.setMessage('', '')
      try {
        await api.put(`/admin/subcategories/${this.editingSubcategory.id}`, {
          name: this.editingSubcategory.name,
          specifications: Array.isArray(this.editingSubcategory.specifications) ? this.editingSubcategory.specifications : [],
          sort_order: Number(this.editingSubcategory.sort_order || 0),
          is_active: Boolean(this.editingSubcategory.is_active),
        })
        this.closeEditSubcategoryModal()
        await this.fetchTaxonomy()
        this.setMessage('success', 'Subcategory updated.')
      } catch (err) {
        this.setMessage('error', err?.response?.data?.message || 'Unable to update subcategory.')
      } finally {
        this.saving = false
      }
    },
  },
}
</script>

<style scoped>
.admin-layout {
  display: flex;
  min-height: 100vh;
}

.main-content {
  flex: 1;
  min-width: 0;
  background: #f8fafc;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.page-body {
  padding: 1rem 1.25rem 2rem;
  overflow: visible;
}

.hero-panel {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(320px, 1fr);
  gap: 1rem;
  margin-bottom: 1rem;
  padding: 1.25rem;
  border-radius: 20px;
  background:
    radial-gradient(circle at top left, rgba(16, 185, 129, 0.18), transparent 34%),
    linear-gradient(135deg, #0f172a 0%, #111827 45%, #164e63 100%);
  color: #e2e8f0;
}

.eyebrow {
  margin: 0 0 0.55rem;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  font-size: 0.72rem;
  font-weight: 700;
  color: #99f6e4;
}

.hero-panel h2 {
  margin: 0;
  font-size: clamp(1.5rem, 2.4vw, 2.3rem);
  line-height: 1.1;
  color: #f8fafc;
}

.hero-copy,
.panel-copy {
  margin: 0.4rem 0 0;
  color: #64748b;
  line-height: 1.5;
}

.hero-copy {
  max-width: 52ch;
  color: rgba(226, 232, 240, 0.86);
}

.metric-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.8rem;
}

.metric-card {
  padding: 1rem;
  border-radius: 16px;
  border: 1px solid rgba(148, 163, 184, 0.18);
  background: rgba(15, 23, 42, 0.42);
  backdrop-filter: blur(12px);
}

.accent-card {
  background: rgba(16, 185, 129, 0.16);
}

.metric-label {
  display: block;
  color: #cbd5e1;
  font-size: 0.82rem;
  margin-bottom: 0.55rem;
}

.metric-card strong {
  display: block;
  font-size: 1.8rem;
  color: #fff;
}

.metric-card small {
  color: #cbd5e1;
}

.panel {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 1rem;
  margin-bottom: 1rem;
  box-shadow: 0 18px 45px rgba(15, 23, 42, 0.06);
}

.panel h3 {
  margin: 0 0 0.75rem;
  color: #0f172a;
}

.composer-panel {
  background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
}

.panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.toolbar-head {
  margin-bottom: 1rem;
}

.toolbar-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.65rem;
  justify-content: flex-end;
}

.search-input {
  min-width: 280px;
}

.filter-select {
  min-width: 150px;
}

.category-list {
  display: grid;
  gap: 1rem;
}

.category-card {
  border: 1px solid #e2e8f0;
  border-radius: 18px;
  padding: 1rem;
  background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
}

.category-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.category-main {
  flex: 1;
}

.category-title-row,
.sub-card-head,
.category-meta,
.sub-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.category-title-row {
  margin-bottom: 0.75rem;
}

.entity-id {
  font-size: 0.78rem;
  font-weight: 700;
  color: #64748b;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.3rem 0.7rem;
  font-size: 0.78rem;
  font-weight: 700;
}

.is-active {
  background: #dcfce7;
  color: #166534;
}

.is-inactive {
  background: #e2e8f0;
  color: #475569;
}

.category-name {
  flex: 1;
}

.sort-input {
  width: 100%;
}

input,
select {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 0.7rem 0.8rem;
  background: #fff;
  color: #0f172a;
}

input:focus,
select:focus {
  outline: none;
  border-color: #14b8a6;
  box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.12);
}

.actions {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.btn {
  border: none;
  border-radius: 12px;
  padding: 0.65rem 0.95rem;
  font-weight: 700;
  cursor: pointer;
  transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
}

.btn:hover:not(:disabled) {
  transform: translateY(-1px);
}

.btn-primary {
  background: linear-gradient(135deg, #0f172a 0%, #164e63 100%);
  color: #fff;
  box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
}

.btn-ghost {
  background: #fff;
  border: 1px solid #cbd5e1;
  color: #334155;
}

.btn-danger {
  background: #fee2e2;
  color: #b91c1c;
}

.category-meta {
  margin: 0.8rem 0 0;
  padding-top: 0.8rem;
  border-top: 1px dashed #cbd5e1;
  color: #475569;
  font-size: 0.92rem;
}

.subcategory-block {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
}

.sub-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 0.85rem;
}

.sub-card {
  padding: 0.9rem;
  border: 1px solid #dbe4ee;
  border-radius: 16px;
  background: #fff;
}

.chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  margin-bottom: 0.85rem;
}

.spec-chip {
  display: inline-flex;
  align-items: center;
  border-radius: 999px;
  padding: 0.35rem 0.65rem;
  background: #ecfeff;
  color: #155e75;
  font-size: 0.82rem;
  font-weight: 600;
}

.muted-chip {
  background: #f1f5f9;
  color: #64748b;
}

.alert {
  border-radius: 14px;
  padding: 0.8rem 0.95rem;
  margin-bottom: 1rem;
  font-weight: 600;
}

.alert-error {
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #b91c1c;
}

.alert-success {
  border: 1px solid #bbf7d0;
  background: #f0fdf4;
  color: #166534;
}

.state {
  color: #64748b;
}

.state-panel {
  padding: 1rem;
  border: 1px dashed #cbd5e1;
  border-radius: 14px;
  background: #f8fafc;
}

.state-panel {
  padding: 1rem;
  border: 1px dashed #cbd5e1;
  border-radius: 14px;
  background: #f8fafc;
}

.category-name-display {
  margin: 0;
  font-size: 1.1rem;
  font-weight: 700;
  color: #0f172a;
}

.sub-name-display {
  margin: 0;
  font-size: 0.95rem;
  font-weight: 700;
  color: #0f172a;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.48);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}

.modal-dialog {
  background: #fff;
  border-radius: 18px;
  box-shadow: 0 25px 50px rgba(15, 23, 42, 0.15);
  max-width: 500px;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.5rem;
  border-bottom: 1px solid #e2e8f0;
  gap: 1rem;
}

.modal-header h3 {
  margin: 0;
  color: #0f172a;
  font-size: 1.25rem;
}

.modal-close {
  background: none;
  border: none;
  font-size: 1.75rem;
  color: #64748b;
  cursor: pointer;
  padding: 0;
  min-width: auto;
  min-height: auto;
}

.modal-close:hover {
  color: #0f172a;
}

.modal-form {
  padding: 1.5rem;
}

.form-group {
  margin-bottom: 1.25rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: #0f172a;
  font-size: 0.95rem;
}

.form-group input {
  width: 100%;
  border: 1px solid #cbd5e1;
  border-radius: 12px;
  padding: 0.7rem 0.8rem;
  background: #fff;
  color: #0f172a;
  font-size: 0.95rem;
}

.form-group input:focus {
  outline: none;
  border-color: #14b8a6;
  box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.12);
}

.form-group small {
  display: block;
  margin-top: 0.4rem;
  color: #64748b;
  font-size: 0.85rem;
}

.checkbox-group {
  margin-top: 1rem;
}

.toggle-label {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  cursor: pointer;
  font-weight: 600;
  color: #0f172a;
  font-size: 0.95rem;
}

.toggle-label input[type='checkbox'] {
  width: auto;
  min-width: 18px;
  margin: 0;
  cursor: pointer;
}

.modal-actions {
  display: flex;
  gap: 0.75rem;
  justify-content: flex-end;
  padding-top: 1rem;
  border-top: 1px solid #e2e8f0;
}

@media (max-width: 900px) {
  .hero-panel,
  .metric-grid,
  .category-form {
    grid-template-columns: 1fr;
  }

  .category-head {
    flex-direction: column;
    align-items: stretch;
  }

  .toolbar-actions,
  .sub-head,
  .panel-head,
  .category-title-row,
  .category-meta {
    flex-direction: column;
    align-items: stretch;
  }

  .search-input,
  .filter-select {
    min-width: 0;
  }

  .modal-dialog {
    max-width: 95%;
  }
}
</style>
