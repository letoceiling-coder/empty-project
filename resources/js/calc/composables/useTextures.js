import { ref } from 'vue'
import axios from 'axios'

export function useTextures() {
  const texturesData = ref([])
  const materials = ref([])
  const loading = ref(false)
  const error = ref(null)

  /**
   * Получить структуру текстур с производителями (как в property.js)
   */
  const getTexturesData = async () => {
    loading.value = true
    error.value = null
    
    try {
      const apiUrl = import.meta.env.VITE_API_URL || '/calc/api'
      const response = await axios.post(apiUrl, {
        success: 'getTexturesData'
      })
      
      if (response.data) {
        texturesData.value = response.data
      }
      
      return response.data
    } catch (err) {
      console.error('Error fetching textures data:', err)
      error.value = err.message || 'Ошибка загрузки текстур'
      texturesData.value = []
      throw err
    } finally {
      loading.value = false
    }
  }

  /**
   * Получить материалы с фильтрацией
   * @param {Object} filters - {texture_id?, manufacturer_id?, color_id?, width?}
   */
  const getMaterials = async (filters = {}) => {
    loading.value = true
    error.value = null
    
    try {
      const apiUrl = import.meta.env.VITE_API_URL || '/calc/api'
      const requestData = {
        success: 'getMaterials',
        ...filters
      }
      
      const response = await axios.post(apiUrl, requestData)
      
      if (response.data) {
        materials.value = response.data
      }
      
      return response.data
    } catch (err) {
      console.error('Error fetching materials:', err)
      error.value = err.message || 'Ошибка загрузки материалов'
      materials.value = []
      throw err
    } finally {
      loading.value = false
    }
  }

  /**
   * Выбрать текстуру и загрузить производителей
   * @param {Number} textureId - ID текстуры
   */
  const selectTexture = async (textureId) => {
    try {
      await getTexturesData()
      
      const textureData = texturesData.value.find(
        item => item.texture.id === textureId
      )
      
      if (textureData) {
        return textureData.manufacturers
      }
      
      return []
    } catch (err) {
      console.error('Error selecting texture:', err)
      return []
    }
  }

  return {
    texturesData,
    materials,
    loading,
    error,
    getTexturesData,
    getMaterials,
    selectTexture
  }
}

