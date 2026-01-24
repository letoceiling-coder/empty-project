<template>
    <div class="notifications-page space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-semibold text-foreground">Уведомления</h1>
                <p class="text-muted-foreground mt-1">Просмотр всех уведомлений</p>
            </div>
        </div>

        <!-- Фильтры -->
        <div class="bg-card rounded-lg border border-border p-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Поиск -->
                <div class="md:col-span-2">
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground">🔍</span>
                        <input
                            type="text"
                            v-model="filters.search"
                            @input="handleSearch"
                            placeholder="Поиск по заголовку и сообщению..."
                            class="w-full h-10 pl-9 pr-3 border border-border rounded bg-background text-sm"
                        />
                    </div>
                </div>

                <!-- Фильтр по статусу -->
                <div>
                    <select
                        v-model="filters.read"
                        @change="handleFilterChange"
                        class="w-full h-10 px-3 border border-border rounded bg-background text-sm"
                    >
                        <option :value="null">Все уведомления</option>
                        <option :value="false">Непрочитанные</option>
                        <option :value="true">Прочитанные</option>
                    </select>
                </div>

                <!-- Фильтр по типу -->
                <div>
                    <select
                        v-model="filters.type"
                        @change="handleFilterChange"
                        class="w-full h-10 px-3 border border-border rounded bg-background text-sm"
                    >
                        <option value="">Все типы</option>
                        <option value="info">Информация</option>
                        <option value="success">Успех</option>
                        <option value="warning">Предупреждение</option>
                        <option value="error">Ошибка</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center py-12">
            <p class="text-muted-foreground">Загрузка уведомлений...</p>
        </div>

        <!-- Error State -->
        <div v-if="error" class="p-4 bg-destructive/10 border border-destructive/20 rounded-lg">
            <p class="text-destructive">{{ error }}</p>
        </div>

        <!-- Notifications List -->
        <div v-if="!loading && notifications.length > 0" class="space-y-3">
            <div
                v-for="notification in notifications"
                :key="notification.id"
                :class="[
                    'bg-card rounded-lg border p-4 transition-colors',
                    !notification.read ? 'border-accent bg-accent/5' : 'border-border'
                ]"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-2">
                            <h3 class="font-semibold text-foreground">{{ notification.title }}</h3>
                            <span
                                v-if="!notification.read"
                                class="h-2 w-2 bg-accent rounded-full flex-shrink-0"
                                title="Непрочитанное"
                            ></span>
                            <span
                                :class="[
                                    'px-2 py-1 text-xs rounded',
                                    getTypeClass(notification.type)
                                ]"
                            >
                                {{ getTypeLabel(notification.type) }}
                            </span>
                        </div>
                        <p class="text-sm text-muted-foreground mb-2">{{ notification.message }}</p>
                        
                        <!-- Вложения -->
                        <div v-if="notification.attachments && Array.isArray(notification.attachments) && notification.attachments.length > 0" class="mt-3 space-y-2">
                            <div class="text-xs font-semibold text-muted-foreground mb-1">Вложения:</div>
                            <div class="flex flex-wrap gap-2">
                                <template v-for="(attachment, index) in notification.attachments" :key="index">
                                    <!-- Изображения -->
                                    <div
                                        v-if="isImage(attachment)"
                                        class="relative group"
                                    >
                                        <a
                                            :href="attachment.url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="block"
                                        >
                                            <img
                                                :src="getImageUrl(attachment.url)"
                                                :alt="attachment.name || 'Изображение'"
                                                :data-original-url="attachment.url"
                                                class="max-w-xs max-h-48 rounded-lg border border-border hover:opacity-90 transition-opacity cursor-pointer"
                                                @error="handleImageError"
                                                @load="handleImageLoad"
                                                loading="lazy"
                                            />
                                        </a>
                                        <div class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-xs p-1 rounded-b-lg opacity-0 group-hover:opacity-100 transition-opacity">
                                            {{ attachment.name || 'Изображение' }}
                                        </div>
                                    </div>
                                    
                                    <!-- Обычные файлы -->
                                    <a
                                        v-else
                                        :href="attachment.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 px-3 py-1.5 bg-accent/10 hover:bg-accent/20 border border-accent/30 rounded-lg text-sm text-foreground transition-colors"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                        <span>{{ attachment.name || 'Файл' }}</span>
                                        <span v-if="attachment.size" class="text-xs text-muted-foreground">
                                            ({{ formatFileSize(attachment.size) }})
                                        </span>
                                    </a>
                                </template>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-4 text-xs text-muted-foreground mt-2">
                            <span>{{ formatDate(notification.created_at) }}</span>
                            <span v-if="notification.read_at">
                                Прочитано: {{ formatDate(notification.read_at) }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button
                            v-if="!notification.read"
                            @click="markAsRead(notification.id)"
                            class="px-3 py-1 text-xs bg-blue-500 hover:bg-blue-600 text-white rounded transition-colors"
                            title="Отметить как прочитанное"
                        >
                            Прочитано
                        </button>
                        <button
                            @click="deleteNotification(notification.id)"
                            class="px-3 py-1 text-xs bg-red-500 hover:bg-red-600 text-white rounded transition-colors"
                            title="Удалить"
                        >
                            Удалить
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-if="!loading && notifications.length === 0" class="bg-card rounded-lg border border-border p-12 text-center">
            <p class="text-muted-foreground">Уведомления не найдены</p>
        </div>

        <!-- Пагинация -->
        <div v-if="pagination && pagination.last_page > 1" class="flex flex-col sm:flex-row items-center justify-between pt-6 border-t border-border gap-4">
            <div class="text-sm text-muted-foreground">
                <span>
                    Показано {{ pagination.from }}-{{ pagination.to }} из {{ pagination.total }}
                </span>
            </div>
            <div class="flex gap-2 items-center">
                <button
                    @click="handlePageChange(pagination.current_page - 1)"
                    :disabled="pagination.current_page === 1"
                    class="px-3 py-2 rounded-md border border-border bg-background hover:bg-accent/10 disabled:opacity-50 disabled:cursor-not-allowed text-sm transition-colors"
                >
                    ← Назад
                </button>
                
                <!-- Номера страниц -->
                <div class="flex gap-1">
                    <button
                        v-for="pageNum in getPageNumbers(pagination.current_page, pagination.last_page)"
                        :key="pageNum"
                        @click="handlePageChange(pageNum)"
                        :class="[
                            'px-3 py-2 rounded-md border text-sm transition-colors min-w-[40px]',
                            pageNum === pagination.current_page
                                ? 'bg-accent text-accent-foreground border-accent font-semibold'
                                : 'border-border bg-background hover:bg-accent/10'
                        ]"
                    >
                        {{ pageNum }}
                    </button>
                </div>
                
                <button
                    @click="handlePageChange(pagination.current_page + 1)"
                    :disabled="pagination.current_page === pagination.last_page"
                    class="px-3 py-2 rounded-md border border-border bg-background hover:bg-accent/10 disabled:opacity-50 disabled:cursor-not-allowed text-sm transition-colors"
                >
                    Вперед →
                </button>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue'
import { apiGet, apiPost, apiDelete } from '../../utils/api'
import Swal from 'sweetalert2'

export default {
    name: 'Notifications',
    setup() {
        const loading = ref(false)
        const error = ref(null)
        const notifications = ref([])
        const pagination = ref(null)
        const filters = ref({
            search: '',
            read: null,
            type: ''
        })
        const currentPage = ref(1)
        const perPage = ref(20)
        const searchTimeout = ref(null)

        const fetchNotifications = async (page = 1) => {
            loading.value = true
            error.value = null
            try {
                const params = new URLSearchParams()
                params.append('page', page)
                params.append('per_page', perPage.value)
                
                if (filters.value.search) {
                    params.append('search', filters.value.search)
                }
                if (filters.value.read !== null) {
                    params.append('read', filters.value.read ? '1' : '0')
                }
                if (filters.value.type) {
                    params.append('type', filters.value.type)
                }

                // Используем прямой путь к API, так как notifications не в v1
                const token = localStorage.getItem('token')
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                }
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`
                }
                
                const response = await fetch(`/api/notifications/all?${params.toString()}`, {
                    method: 'GET',
                    headers,
                })
                
                if (!response.ok) {
                    throw new Error('Ошибка загрузки уведомлений')
                }

                const data = await response.json()
                
                // Обрабатываем notifications и attachments
                let notificationsData = data.data || []
                
                // Обрабатываем attachments - убеждаемся, что это массив
                notificationsData = notificationsData.map(notification => {
                    if (notification.attachments) {
                        // Если attachments это строка, парсим JSON
                        if (typeof notification.attachments === 'string') {
                            try {
                                notification.attachments = JSON.parse(notification.attachments)
                            } catch (e) {
                                console.warn('Failed to parse attachments:', e)
                                notification.attachments = []
                            }
                        }
                        // Убеждаемся, что это массив
                        if (!Array.isArray(notification.attachments)) {
                            notification.attachments = []
                        }
                    } else {
                        notification.attachments = []
                    }
                    return notification
                })
                
                notifications.value = notificationsData
                pagination.value = {
                    current_page: data.current_page || 1,
                    last_page: data.last_page || 1,
                    per_page: data.per_page || perPage.value,
                    total: data.total || 0,
                    from: data.from || 0,
                    to: data.to || 0
                }
                currentPage.value = data.current_page || 1
            } catch (err) {
                error.value = err.message || 'Ошибка загрузки уведомлений'
            } finally {
                loading.value = false
            }
        }

        const handleSearch = () => {
            if (searchTimeout.value) {
                clearTimeout(searchTimeout.value)
            }
            searchTimeout.value = setTimeout(() => {
                currentPage.value = 1
                fetchNotifications(1)
            }, 500)
        }

        const handleFilterChange = () => {
            currentPage.value = 1
            fetchNotifications(1)
        }

        const handlePageChange = (page) => {
            fetchNotifications(page)
        }

        const markAsRead = async (id) => {
            try {
                const token = localStorage.getItem('token')
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                }
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`
                }
                
                const response = await fetch(`/api/notifications/${id}/read`, {
                    method: 'POST',
                    headers,
                })
                
                if (response.ok) {
                    await fetchNotifications(currentPage.value)
                }
            } catch (err) {
                console.error('Error marking notification as read:', err)
            }
        }

        const deleteNotification = async (id) => {
            const result = await Swal.fire({
                title: 'Удалить уведомление?',
                text: 'Вы уверены, что хотите удалить это уведомление?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Да, удалить',
                cancelButtonText: 'Отмена',
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
            })

            if (!result.isConfirmed) return

            try {
                const token = localStorage.getItem('token')
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                }
                if (token) {
                    headers['Authorization'] = `Bearer ${token}`
                }
                
                const response = await fetch(`/api/notifications/${id}`, {
                    method: 'DELETE',
                    headers,
                })
                
                if (!response.ok) {
                    throw new Error('Ошибка удаления уведомления')
                }

                await Swal.fire({
                    title: 'Уведомление удалено',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                })

                await fetchNotifications(currentPage.value)
            } catch (err) {
                Swal.fire({
                    title: 'Ошибка',
                    text: err.message || 'Ошибка удаления уведомления',
                    icon: 'error',
                    confirmButtonText: 'ОК'
                })
            }
        }

        const formatDate = (dateString) => {
            if (!dateString) return ''
            const date = new Date(dateString)
            return date.toLocaleString('ru-RU', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            })
        }

        const getTypeLabel = (type) => {
            const labels = {
                'info': 'Информация',
                'success': 'Успех',
                'warning': 'Предупреждение',
                'error': 'Ошибка'
            }
            return labels[type] || type
        }

        const getTypeClass = (type) => {
            const classes = {
                'info': 'bg-blue-500/10 text-blue-500',
                'success': 'bg-green-500/10 text-green-500',
                'warning': 'bg-yellow-500/10 text-yellow-500',
                'error': 'bg-red-500/10 text-red-500'
            }
            return classes[type] || 'bg-muted text-muted-foreground'
        }

        const getPageNumbers = (currentPage, lastPage) => {
            const pages = []
            const maxVisible = 5
            
            if (lastPage <= maxVisible) {
                for (let i = 1; i <= lastPage; i++) {
                    pages.push(i)
                }
            } else {
                if (currentPage <= 3) {
                    for (let i = 1; i <= 5; i++) {
                        pages.push(i)
                    }
                } else if (currentPage >= lastPage - 2) {
                    for (let i = lastPage - 4; i <= lastPage; i++) {
                        pages.push(i)
                    }
                } else {
                    for (let i = currentPage - 2; i <= currentPage + 2; i++) {
                        pages.push(i)
                    }
                }
            }
            
            return pages
        }

        const formatFileSize = (bytes) => {
            if (!bytes) return '0 B'
            const k = 1024
            const sizes = ['B', 'KB', 'MB', 'GB']
            const i = Math.floor(Math.log(bytes) / Math.log(k))
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
        }

        const isImage = (attachment) => {
            if (!attachment) return false
            const mimeType = attachment.mime_type || ''
            const url = attachment.url || ''
            const name = attachment.name || ''
            
            // Проверяем по MIME типу
            if (mimeType.startsWith('image/')) {
                return true
            }
            
            // Проверяем по расширению файла
            const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg', '.bmp']
            const lowerName = name.toLowerCase()
            const lowerUrl = url.toLowerCase()
            
            return imageExtensions.some(ext => lowerName.endsWith(ext) || lowerUrl.endsWith(ext))
        }

        const handleImageError = (event) => {
            console.error('Image load error:', {
                src: event.target.src,
                url: event.target.getAttribute('data-original-url') || event.target.src
            })
            // Если изображение не загрузилось, заменяем на placeholder
            event.target.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2VlZSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj7QndC+0LLRi9C5INC40L3QuNGG0LjQsNC70LjQt9Cw0LXRgtGB0Y88L3RleHQ+PC9zdmc+'
            event.target.alt = 'Изображение не загружено'
        }
        
        const handleImageLoad = (event) => {
            console.log('Image loaded successfully:', event.target.src)
        }
        
        const getImageUrl = (url) => {
            if (!url) return ''
            
            // Если URL с HTTPS и мы на HTTP, используем прокси
            if (url.startsWith('https://') && window.location.protocol === 'http:') {
                return `/api/image-proxy?url=${encodeURIComponent(url)}`
            }
            
            return url
        }

        onMounted(() => {
            fetchNotifications(1)
        })

        return {
            loading,
            error,
            notifications,
            pagination,
            filters,
            handleSearch,
            handleFilterChange,
            handlePageChange,
            markAsRead,
            deleteNotification,
            formatDate,
            formatFileSize,
            isImage,
            handleImageError,
            handleImageLoad,
            getImageUrl,
            getTypeLabel,
            getTypeClass,
            getPageNumbers
        }
    }
}
</script>

