import { createApp } from 'vue'
import axios from '@nextcloud/axios'

const app = {
	data() {
		return {
			items: [],
			categories: [],
			searchQuery: '',
			selectedCategory: '',
			showIconPicker: false,
			showAddModal: false,
			showResetModal: false,
			selectedItem: null,
			resetItem: null,
			newItem: {
				name: '',
				category_id: null,
				icon: 'box',
				estimated_days: null
			},
			availableIcons: [
				'box', 'toilet-paper', 'soap', 'shampoo', 'toothpaste', 
				'detergent', 'sponge', 'trash', 'broom', 'spray',
				'water', 'food', 'milk', 'bread', 'coffee',
				'medicine', 'battery', 'lightbulb', 'filter', 'bag'
			]
		}
	},
	computed: {
		filteredItems() {
			let filtered = this.items
			
			if (this.searchQuery) {
				const query = this.searchQuery.toLowerCase()
				filtered = filtered.filter(item => 
					item.name.toLowerCase().includes(query)
				)
			}
			
			if (this.selectedCategory) {
				filtered = filtered.filter(item => 
					item.category_id === parseInt(this.selectedCategory)
				)
			}
			
			return filtered
		}
	},
	mounted() {
		this.loadItems()
		this.loadCategories()
	},
	methods: {
		async loadItems() {
			try {
				const response = await axios.get(OC.generateUrl('/apps/foodlist/api/items'))
				this.items = response.data
			} catch (error) {
				console.error('Error loading items:', error)
			}
		},
		async loadCategories() {
			try {
				const response = await axios.get(OC.generateUrl('/apps/foodlist/api/categories'))
				this.categories = response.data
			} catch (error) {
				console.error('Error loading categories:', error)
			}
		},
		handleAddItem() {
			if (!this.searchQuery.trim()) return
			
			const existingItem = this.items.find(item => 
				item.name.toLowerCase() === this.searchQuery.toLowerCase()
			)
			
			if (existingItem) {
				// Item exists, just filter to show it
				this.selectedCategory = ''
			} else {
				// New item, show modal
				this.newItem.name = this.searchQuery
				this.showAddModal = true
			}
		},
		async saveNewItem() {
			if (!this.newItem.name.trim()) return
			
			try {
				await axios.post(OC.generateUrl('/apps/foodlist/api/items'), {
					name: this.newItem.name,
					category_id: this.newItem.category_id,
					icon: this.newItem.icon,
					estimated_days: this.newItem.estimated_days
				})
				this.newItem = { name: '', category_id: null, icon: 'box', estimated_days: null }
				this.searchQuery = ''
				this.showAddModal = false
				this.loadItems()
			} catch (error) {
				console.error('Error adding item:', error)
			}
		},
		async deleteItem(id) {
			if (!confirm('Are you sure you want to delete this item?')) return
			
			try {
				await axios.delete(OC.generateUrl(`/apps/foodlist/api/items/${id}`))
				this.loadItems()
			} catch (error) {
				console.error('Error deleting item:', error)
			}
		},
		resetDate(item) {
			this.resetItem = item
			this.showResetModal = true
		},
		async confirmReset() {
			try {
				await axios.post(OC.generateUrl(`/apps/foodlist/api/items/${this.resetItem.id}/reset`))
				this.showResetModal = false
				this.resetItem = null
				this.loadItems()
			} catch (error) {
				console.error('Error resetting item:', error)
			}
		},
		openIconPicker(item) {
			this.selectedItem = item
			this.showIconPicker = true
		},
		async selectIcon(icon) {
			if (this.selectedItem) {
				try {
					await axios.put(OC.generateUrl(`/apps/foodlist/api/items/${this.selectedItem.id}`), {
						icon: icon
					})
					this.selectedItem.icon = icon
					this.showIconPicker = false
					this.selectedItem = null
					this.loadItems()
				} catch (error) {
					console.error('Error updating icon:', error)
				}
			}
		},
		formatDate(dateString) {
			const date = new Date(dateString)
			return date.toLocaleDateString('en-US', { 
				year: 'numeric', 
				month: 'short', 
				day: 'numeric' 
			})
		},
		getDaysRemaining(item) {
			const daysUsed = item.estimated_days || item.average_days
			if (!daysUsed) return null
			
			const dateAdded = new Date(item.date_added)
			const now = new Date()
			const daysSince = Math.floor((now - dateAdded) / (1000 * 60 * 60 * 24))
			const remaining = daysUsed - daysSince
			
			return remaining
		},
		getProgressPercentage(item) {
			const daysUsed = item.estimated_days || item.average_days
			if (!daysUsed) return 100
			
			const dateAdded = new Date(item.date_added)
			const now = new Date()
			const daysSince = Math.floor((now - dateAdded) / (1000 * 60 * 60 * 24))
			const percentage = Math.max(0, Math.min(100, (1 - daysSince / daysUsed) * 100))
			
			return percentage
		},
		isExpired(item) {
			const daysRemaining = this.getDaysRemaining(item)
			return daysRemaining !== null && daysRemaining <= 0
		},
		filterItems() {
			// Category filter is handled by computed property
		}
	},
	template: `
		<div id="foodlist-app">
			<div class="foodlist-header">
				<h1>Food List</h1>
				<div class="foodlist-controls">
					<div class="search-container">
						<input 
							type="text" 
							v-model="searchQuery" 
							@keyup.enter="handleAddItem" 
							placeholder="Search or add item..."
							class="search-input"
						/>
						<button @click="handleAddItem" class="add-button" title="Add Item">
							<span class="icon-plus"></span>
						</button>
					</div>
					<select v-model="selectedCategory" @change="filterItems" class="category-filter">
						<option value="">All Categories</option>
						<option v-for="cat in categories" :key="cat.id" :value="cat.id">
							{{ cat.name }}
						</option>
					</select>
				</div>
			</div>

			<div class="items-grid" v-if="filteredItems.length > 0">
				<div 
					v-for="item in filteredItems" 
					:key="item.id" 
					class="item-card"
					:class="{ 'expired': isExpired(item) }"
				>
					<div class="item-icon-container" @click="openIconPicker(item)">
						<i :class="'icon-' + item.icon" class="item-icon"></i>
					</div>
					<div class="item-info">
						<h3 class="item-name">{{ item.name }}</h3>
						<div 
							class="item-date" 
							:class="{ 'expired': isExpired(item) }"
							@click="resetDate(item)"
						>
							{{ formatDate(item.date_added) }}
						</div>
						<div v-if="getDaysRemaining(item) !== null" class="progress-container">
							<div class="progress-bar">
								<div 
									class="progress-fill" 
									:style="{ width: getProgressPercentage(item) + '%' }"
									:class="{ 'expired': isExpired(item) }"
								></div>
							</div>
							<div class="progress-text">
								{{ getDaysRemaining(item) }} days remaining
								<span v-if="item.average_days">(avg: {{ item.average_days }} days)</span>
							</div>
						</div>
					</div>
					<button @click="deleteItem(item.id)" class="delete-button" title="Delete">
						<span class="icon-delete"></span>
					</button>
				</div>
			</div>

			<div v-else class="empty-state">
				<p>No items yet. Start by adding an item using the search bar above.</p>
			</div>

			<!-- Icon Picker Modal -->
			<div v-if="showIconPicker" class="modal-overlay" @click="showIconPicker = false">
				<div class="modal-content" @click.stop>
					<h2>Select Icon</h2>
					<div class="icon-grid">
						<div 
							v-for="icon in availableIcons" 
							:key="icon"
							class="icon-option"
							:class="{ 'selected': selectedItem && selectedItem.icon === icon }"
							@click="selectIcon(icon)"
						>
							<i :class="'icon-' + icon"></i>
						</div>
					</div>
				</div>
			</div>

			<!-- Add Item Modal -->
			<div v-if="showAddModal" class="modal-overlay" @click="showAddModal = false">
				<div class="modal-content" @click.stop>
					<h2>Add New Item</h2>
					<div class="form-group">
						<label>Name:</label>
						<input type="text" v-model="newItem.name" />
					</div>
					<div class="form-group">
						<label>Estimated Days:</label>
						<input type="number" v-model.number="newItem.estimated_days" placeholder="Optional" />
					</div>
					<div class="form-group">
						<label>Category:</label>
						<select v-model.number="newItem.category_id">
							<option :value="null">None</option>
							<option v-for="cat in categories" :key="cat.id" :value="cat.id">
								{{ cat.name }}
							</option>
						</select>
					</div>
					<div class="form-group">
						<label>Icon:</label>
						<div class="icon-selector">
							<div 
								v-for="icon in availableIcons" 
								:key="icon"
								class="icon-option-small"
								:class="{ 'selected': newItem.icon === icon }"
								@click="newItem.icon = icon"
							>
								<i :class="'icon-' + icon"></i>
							</div>
						</div>
					</div>
					<div class="modal-actions">
						<button @click="saveNewItem" class="btn-primary">Add Item</button>
						<button @click="showAddModal = false" class="btn-secondary">Cancel</button>
					</div>
				</div>
			</div>

			<!-- Reset Confirmation Modal -->
			<div v-if="showResetModal" class="modal-overlay" @click="showResetModal = false">
				<div class="modal-content" @click.stop>
					<h2>Reset Date?</h2>
					<p>Confirm that you've restocked <strong>{{ resetItem?.name }}</strong></p>
					<div class="modal-actions">
						<button @click="confirmReset" class="btn-primary">Confirm</button>
						<button @click="showResetModal = false" class="btn-secondary">Cancel</button>
					</div>
				</div>
			</div>
		</div>
	`
}

createApp(app).mount('#foodlist-app')
