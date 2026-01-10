import { ref } from 'vue'
import axios from 'axios'
import { noty } from '../utils/noty'

export function useClients() {
  const clients = ref([])
  const loading = ref(false)
  const error = ref(null)
  const newClient = ref([])
  const userClient = ref(false)
  const userClientAdress = ref([])
  const maxClient = ref(1)
  const max = ref(1)

  const clearElems = () => {
    // Очистка элементов формы
    // Реализация зависит от вашей логики
  }

  const getStorageReturn = () => {
    const stored = localStorage.getItem('newClient')
    if (stored) {
      try {
        const parsed = JSON.parse(stored)
        newClient.value = parsed.newClient || []
        userClient.value = parsed.userClient || false
        userClientAdress.value = parsed.userClientAdress || []
      } catch (e) {
        console.error('Error parsing stored data:', e)
      }
    }
  }

  const saveClient = (clientData) => {
    const error = ref(false)
    
    if (!clientData.name) {
      noty('warning', 'Заполните Имя')
      error.value = true
    }
    
    if (!clientData.phone) {
      noty('warning', 'Заполните телефон')
      error.value = true
    } else if (clientData.phone.indexOf('_') !== -1) {
      noty('warning', 'Номер телефона заполнен не полностью')
      error.value = true
    }
    
    if (!clientData.adress) {
      noty('warning', 'Заполните адрес')
      error.value = true
    }
    
    if (error.value) return false

    // Логика сохранения клиента (аналогично оригинальному коду)
    if (userClient.value === false) {
      userClient.value = []
      maxClient.value = 1

      userClient.value.push({
        id: maxClient.value,
        user_id: window.user_id,
        name: clientData.name,
        phone: clientData.phone
      })
      
      max.value = 1
      userClientAdress.value.push({
        id: max.value,
        user_id: window.user_id,
        client_id: maxClient.value,
        adress: clientData.adress
      })
      
      newClient.value.push({
        room_id: clientData.room_id,
        client_id: maxClient.value,
        id_user: window.user_id,
        name: clientData.name,
        phone: clientData.phone,
        adress: clientData.adress,
        adress_id: max.value,
        newCeiling: true,
        newClient: true,
        newAdress: true
      })
      
      if (window.showNoty) {
        noty('success', 'Создан новый клиент')
        noty('success', 'Добавлен новый адрес')
        noty('success', 'Создан новый чертеж')
      }
    } else {
      // Логика для существующего клиента
      const existingClient = userClient.value.find(
        item => item.name === clientData.name && item.phone === clientData.phone
      )
      
      if (existingClient) {
        // Обработка существующего клиента
        // ... (полная логика из оригинального кода)
      } else {
        // Создание нового клиента
        // ... (полная логика из оригинального кода)
      }
    }

    return true
  }

  /**
   * Получить список клиентов с адресами и помещениями
   */
  const getClients = async () => {
    // Если уже идет загрузка, не делаем повторный запрос
    if (loading.value) {
      return clients.value
    }
    
    // Если данные уже загружены, возвращаем существующие данные
    if (clients.value.length > 0) {
      return clients.value
    }
    
    loading.value = true
    error.value = null
    
    try {
      // Используем правильный endpoint из routes/web.php
      const response = await axios.post('/calc/api', {
        success: 'getClients'
      })
      
      if (response.data && Array.isArray(response.data)) {
        // Фильтруем и нормализуем данные перед сохранением
        clients.value = response.data
          .filter(client => client && client.id)
          .map(client => ({
            id: client.id,
            name: client.name || ('Клиент #' + client.id),
            phone: client.phone || '',
            email: client.email || '',
            notes: client.notes || '',
            addresses: (client.addresses || []).map(address => ({
              id: address.id,
              address: address.address || '',
              city: address.city || '',
              postal_code: address.postal_code || '',
              is_default: address.is_default || false,
              rooms: (address.rooms || []).map(room => ({
                id: room.id,
                name: room.name || ('Помещение #' + room.id),
                description: room.description || '',
                client_address_id: room.client_address_id || null,
              })),
            })),
          }))
      } else {
        clients.value = []
      }
      
      return clients.value
    } catch (err) {
      console.error('Error fetching clients:', err)
      error.value = err.message || 'Ошибка загрузки клиентов'
      clients.value = []
      throw err
    } finally {
      loading.value = false
    }
  }

  /**
   * Получить адреса клиента
   * @param {Number} clientId - ID клиента
   */
  const getClientAddresses = (clientId) => {
    const client = clients.value.find(c => c.id === clientId)
    return client ? client.addresses : []
  }

  /**
   * Получить помещения по адресу
   * @param {Number} addressId - ID адреса
   */
  const getRoomsByAddress = (addressId) => {
    for (const client of clients.value) {
      const address = client.addresses.find(a => a.id === addressId)
      if (address) {
        return address.rooms || []
      }
    }
    return []
  }

  /**
   * Сохранить клиента через API
   * @param {Object} clientData - Данные клиента
   */
  const saveClientViaAPI = async (clientData) => {
    loading.value = true
    error.value = null
    
    try {
      // TODO: Добавить endpoint для сохранения клиента, если потребуется
      // Пока используем локальное сохранение
      const saved = saveClient(clientData)
      if (saved) {
        // После сохранения обновляем список клиентов
        await getClients()
      }
      return saved
    } catch (err) {
      console.error('Error saving client:', err)
      error.value = err.message || 'Ошибка сохранения клиента'
      throw err
    } finally {
      loading.value = false
    }
  }

  return {
    clients,
    loading,
    error,
    newClient,
    userClient,
    userClientAdress,
    maxClient,
    max,
    clearElems,
    getStorageReturn,
    saveClient,
    getClients,
    getClientAddresses,
    getRoomsByAddress,
    saveClientViaAPI
  }
}

