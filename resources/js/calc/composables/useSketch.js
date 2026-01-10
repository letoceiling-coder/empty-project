import { ref } from 'vue'
import axios from 'axios'
import { noty } from '../utils/noty'

export function useSketch() {
  const loading = ref(false)
  const error = ref(null)
  const currentSketch = ref(null)

  /**
   * Сохранить чертеж через API
   * @param {Object} sketchData - Данные чертежа
   */
  const saveSketch = async (sketchData) => {
    loading.value = true
    error.value = null
    
    try {
      const apiUrl = import.meta.env.VITE_API_URL || '/calc/api/sketch'
      
      // Настройка CSRF токена для axios
      axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
      
      const response = await axios.post(apiUrl, sketchData)
      
      if (response.data && response.data.success) {
        currentSketch.value = response.data.data.sketch
        
        if (window.showNoty) {
          noty('success', response.data.message || 'Чертеж успешно сохранен')
        }
        
        return response.data.data
      } else {
        throw new Error(response.data?.message || 'Ошибка сохранения чертежа')
      }
    } catch (err) {
      console.error('Error saving sketch:', err)
      
      let errorMessage = 'Ошибка сохранения чертежа'
      
      if (err.response) {
        // Ошибка от сервера
        if (err.response.status === 422) {
          // Ошибки валидации
          const errors = err.response.data?.errors || {}
          const errorMessages = Object.values(errors).flat()
          errorMessage = errorMessages.join(', ') || 'Ошибка валидации данных'
        } else if (err.response.status === 403) {
          errorMessage = err.response.data?.message || 'Нет доступа к данному ресурсу'
        } else {
          errorMessage = err.response.data?.message || err.response.data?.error || errorMessage
        }
      } else if (err.request) {
        errorMessage = 'Не удалось соединиться с сервером'
      } else {
        errorMessage = err.message || errorMessage
      }
      
      error.value = errorMessage
      
      if (window.showNoty) {
        noty('error', errorMessage)
      }
      
      throw err
    } finally {
      loading.value = false
    }
  }

  /**
   * Получить чертеж по calc_id
   * @param {String} calcId - ID расчета
   */
  const getSketch = async (calcId) => {
    loading.value = true
    error.value = null
    
    try {
      // TODO: Добавить endpoint для получения чертежа по calc_id
      // Пока возвращаем null
      console.warn('Получение чертежа по calc_id пока не реализовано через API')
      return null
    } catch (err) {
      console.error('Error fetching sketch:', err)
      error.value = err.message || 'Ошибка загрузки чертежа'
      throw err
    } finally {
      loading.value = false
    }
  }

  /**
   * Загрузить чертеж для редактирования
   * @param {String} calcId - ID расчета
   */
  const loadSketch = async (calcId) => {
    try {
      const sketch = await getSketch(calcId)
      if (sketch) {
        currentSketch.value = sketch
      }
      return sketch
    } catch (err) {
      console.error('Error loading sketch:', err)
      throw err
    }
  }

  /**
   * Удалить чертеж
   * @param {String} calcId - ID расчета
   */
  const deleteSketch = async (calcId) => {
    loading.value = true
    error.value = null
    
    try {
      // TODO: Добавить endpoint для удаления чертежа, если потребуется
      console.warn('Удаление чертежа пока не реализовано через API')
      return false
    } catch (err) {
      console.error('Error deleting sketch:', err)
      error.value = err.message || 'Ошибка удаления чертежа'
      
      if (window.showNoty) {
        noty('error', error.value)
      }
      
      throw err
    } finally {
      loading.value = false
    }
  }

  return {
    loading,
    error,
    currentSketch,
    saveSketch,
    getSketch,
    loadSketch,
    deleteSketch
  }
}

