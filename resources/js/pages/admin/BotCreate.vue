<template>
    <div class="bot-create-page space-y-6">
        <div class="mb-4">
            <button
                @click="$router.push({ name: 'admin.bots' })"
                class="flex items-center gap-2 text-muted-foreground hover:text-foreground transition-colors"
            >
                ← Назад к списку ботов
            </button>
        </div>

        <div>
            <h1 class="text-3xl font-semibold text-foreground mb-1">Добавить бота</h1>
            <p class="text-muted-foreground">Создание нового Telegram бота</p>
        </div>

        <!-- Error State -->
        <div v-if="error" class="p-4 bg-destructive/10 border border-destructive/20 rounded-lg">
            <p class="text-destructive">{{ error }}</p>
        </div>

        <!-- Form -->
        <div class="bg-card rounded-lg border border-border">
            <form @submit.prevent="saveBot" class="p-6 space-y-4">
                <div>
                    <label class="text-sm font-medium mb-1 block">Название бота *</label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        placeholder="Мой бот"
                        class="w-full h-10 px-3 border border-border rounded bg-background focus:outline-none focus:ring-2 focus:ring-ring"
                    />
                </div>
                <div>
                    <label class="text-sm font-medium mb-1 block">Токен бота *</label>
                    <input
                        v-model="form.token"
                        type="text"
                        required
                        placeholder="1234567890:ABCdefGHIjklMNOpqrsTUVwxyz"
                        class="w-full h-10 px-3 border border-border rounded bg-background focus:outline-none focus:ring-2 focus:ring-ring font-mono text-sm"
                    />
                    <p class="text-xs text-muted-foreground mt-1">Получить токен можно у @BotFather</p>
                </div>
                <div>
                    <label class="text-sm font-medium mb-1 block">Приветственное сообщение</label>
                    <textarea
                        v-model="form.welcome_message"
                        rows="4"
                        placeholder="Добро пожаловать! Это приветственное сообщение..."
                        class="w-full px-3 py-2 border border-border rounded bg-background focus:outline-none focus:ring-2 focus:ring-ring resize-none"
                    ></textarea>
                </div>
                <div>
                    <label class="text-sm font-medium mb-1 block">Активен</label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="w-4 h-4"
                        />
                        <span class="text-sm">Бот активен</span>
                    </label>
                </div>
                <div class="flex gap-2 pt-4 border-t border-border">
                    <button
                        type="button"
                        @click="$router.push({ name: 'admin.bots' })"
                        class="flex-1 h-10 px-4 border border-border bg-background/50 hover:bg-accent/10 rounded-lg transition-colors"
                    >
                        Отмена
                    </button>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="flex-1 h-10 px-4 bg-accent/10 backdrop-blur-xl text-accent border border-accent/40 hover:bg-accent/20 rounded-lg transition-colors disabled:opacity-50"
                    >
                        {{ saving ? 'Сохранение...' : 'Сохранить' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

<script>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { apiPost } from '../../utils/api'
import Swal from 'sweetalert2'

export default {
    name: 'BotCreate',
    setup() {
        const router = useRouter()
        const saving = ref(false)
        const error = ref(null)
        
        const form = ref({
            name: '',
            token: '',
            welcome_message: '',
            is_active: true,
            webhook_allowed_updates: 'message, callback_query',
            webhook_max_connections: 40,
            webhook_secret_token: '',
        })

        const saveBot = async () => {
            saving.value = true
            error.value = null
            try {
                const botData = {
                    name: form.value.name.trim(),
                    token: form.value.token.trim(),
                    welcome_message: form.value.welcome_message?.trim() || null,
                    is_active: form.value.is_active,
                }

                const allowedUpdates = form.value.webhook_allowed_updates
                    .split(',')
                    .map(u => u.trim())
                    .filter(u => u)
                
                botData.webhook = {
                    allowed_updates: allowedUpdates,
                    max_connections: form.value.webhook_max_connections || 40,
                }
                
                if (form.value.webhook_secret_token?.trim()) {
                    botData.webhook.secret_token = form.value.webhook_secret_token.trim()
                }

                const response = await apiPost('/bots', botData)

                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({}))
                    throw new Error(errorData.message || 'Ошибка сохранения бота')
                }

                await Swal.fire({
                    title: 'Бот создан',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                })

                router.push({ name: 'admin.bots' })
            } catch (err) {
                error.value = err.message || 'Ошибка сохранения бота'
                Swal.fire({
                    title: 'Ошибка',
                    text: err.message || 'Ошибка сохранения бота',
                    icon: 'error',
                    confirmButtonText: 'ОК'
                })
            } finally {
                saving.value = false
            }
        }

        return {
            saving,
            error,
            form,
            saveBot,
        }
    }
}
</script>
