<template>
  <div class="content" :class="{ 'main-2-active': activeSection === 'main-2' }">
    <!-- Header Navigation -->
    <div class="header-block container" v-show="activeSection !== 'main-2'">
      <div 
        v-for="icon in headerIcons" 
        :key="icon.id"
        class="icons" 
        :class="{ active: activeSection === icon.id }"
        :data-includes="icon.id"
        @click="handleIconClick(icon.id)"
      >
        <img :src="icon.src" :title="icon.title">
      </div>
    </div>

    <!-- Main Sections -->
    <Main1Section v-if="activeSection === 'main-1'" />
    <Main2Section v-if="activeSection === 'main-2'" />
    <Main3Section v-if="activeSection === 'main-3'" />
    <Main4Section v-if="activeSection === 'main-4'" />
    <Main5Section v-if="activeSection === 'main-5'" />
    <Main6Section v-if="activeSection === 'main-6'" />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAppStore } from './stores/appStore'
import Main1Section from './components/Main1Section.vue'
import Main2Section from './components/Main2Section.vue'
import Main3Section from './components/Main3Section.vue'
import Main4Section from './components/Main4Section.vue'
import Main5Section from './components/Main5Section.vue'
import Main6Section from './components/Main6Section.vue'

const store = useAppStore()
const activeSection = ref('main-2')

const headerIcons = [
  { id: 'main-1', src: '/calc-assets/images/icon/blueprint.png', title: '' },
  { id: 'main-2', src: '/calc-assets/images/icon/add.png', title: 'Новый чертеж' },
  { id: 'main-3', src: '/calc-assets/images/icon/listing.png', title: '' },
  { id: 'main-4', src: '/calc-assets/images/icon/project-management.png', title: '' },
  { id: 'main-5', src: '/calc-assets/images/icon/document.png', title: '' },
  { id: 'main-6', src: '/calc-assets/images/icon/user.png', title: '' }
]

const handleIconClick = (sectionId) => {
  activeSection.value = sectionId
  
  if (sectionId === 'main-2') {
    store.clearElems()
  }
  
  if (['main-1', 'main-3', 'main-4', 'main-5'].includes(sectionId)) {
    store.setCeilingOne(true)
  }
  
  if (sectionId === 'main-6') {
    store.listGroopRedactor()
  }
}

onMounted(() => {
  // Загружаем комнаты только один раз при инициализации приложения
  // getRooms() теперь сам проверяет флаг загрузки, поэтому можно безопасно вызывать
  store.getRooms().catch(err => {
    console.warn('Ошибка при загрузке комнат:', err)
  })
  
  if (localStorage.getItem('newClient') != null) {
    store.getStorageReturn()
  }
})
</script>

<style scoped>
.header-block .icons {
  cursor: pointer;
  padding: 10px;
  border: 2px solid transparent;
}

.header-block .icons.active {
  border-color: blue;
}

/* Скрываем скролл и делаем content на всю высоту когда main-2 активен */
.content.main-2-active {
  height: 100vh;
  overflow: hidden;
}
</style>

