import { ref } from 'vue'
import axios from 'axios'

// Глобальные переменные для singleton pattern (на уровне модуля)
// Это гарантирует, что все компоненты используют одни и те же данные
let roomsInstance = null
let loadingPromise = null

export function useRooms() {
  // Создаем singleton - если экземпляр уже существует, возвращаем его
  if (roomsInstance) {
    return roomsInstance
  }
  
  // Создаем новый экземпляр только при первом вызове
  const rooms = ref([])
  const loading = ref(false)

  const getRooms = async (clientId = null, clientAddressId = null) => {
    // Если уже идет загрузка, ждем завершения существующего промиса
    if (loading.value && loadingPromise) {
      console.log('getRooms: уже идет загрузка, ждем завершения существующего запроса')
      try {
        return await loadingPromise
      } catch (e) {
        // Если запрос упал, возвращаем существующие данные
        return rooms.value
      }
    }
    
    // Если данные уже загружены и нет фильтров, возвращаем существующие данные
    if (rooms.value.length > 0 && !clientId && !clientAddressId) {
      console.log('getRooms: данные уже загружены, возвращаем существующие данные', rooms.value.length)
      return rooms.value
    }
    
    console.log('getRooms: начинаем загрузку...', { clientId, clientAddressId })
    loading.value = true
    
    // Создаем промис загрузки и сохраняем его глобально
    loadingPromise = (async () => {
    try {
      // Используем локальный API endpoint
      const apiUrl = import.meta.env.VITE_API_URL || '/calc/api'
      const requestData = {
        success: 'getRooms'
      }
      
      if (clientId) {
        requestData.client_id = clientId
      }
      if (clientAddressId) {
        requestData.client_address_id = clientAddressId
      }
      
      const response = await axios.post(apiUrl, requestData)
      console.log('getRooms: получен ответ от API', response.data?.length || 0)
      if (response.data && Array.isArray(response.data)) {
        // Фильтруем и нормализуем данные перед сохранением
        rooms.value = response.data
          .filter(room => room && room.id)
          .map(room => ({
            id: room.id,
            name: room.name || ('Помещение #' + room.id),
            description: room.description || '',
            client_address_id: room.client_address_id || null,
          }))
        console.log('getRooms: данные нормализованы и сохранены', rooms.value.length)
      } else {
        rooms.value = []
        console.warn('getRooms: получен некорректный ответ от API', response.data)
      }
      return rooms.value
    } catch (error) {
      console.error('Error fetching rooms:', error)
      // В режиме разработки просто логируем ошибку и используем пустой массив
      console.warn('API недоступен, используем пустой массив')
      rooms.value = []
      throw error
    } finally {
      loading.value = false
      loadingPromise = null // Очищаем промис после завершения
    }
    })()
    
    try {
      return await loadingPromise
    } catch (error) {
      // Ошибка уже обработана в промисе
      return rooms.value
    }
  }

  const createRoom = async (roomData) => {
    try {
      const apiUrl = import.meta.env.VITE_API_URL || '/calc/api'
      // TODO: Добавить endpoint для создания помещения, если потребуется
      // Пока используем локальное сохранение
      console.warn('Создание помещения пока не реализовано через API')
      return null
    } catch (error) {
      console.error('Error creating room:', error)
      throw error
    }
  }

  // Сохраняем экземпляр для повторного использования
  roomsInstance = {
    rooms,
    loading,
    getRooms,
    createRoom
  }
  
  return roomsInstance
}

