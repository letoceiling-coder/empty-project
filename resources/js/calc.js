import { createApp } from 'vue'
import App from './calc/App.vue'
import { inputMask } from './calc/directives/inputMask'

const app = createApp(App)

// Регистрируем директиву для маски ввода
app.directive('mask', inputMask)

app.mount('#calc-app')

