<template>
  <div id="main-2" style="display: block;">
    <!-- Popup для выбора фактуры и производителя (нужно для sketch.js) -->
    <!-- Всегда присутствует в DOM для sketch.js, даже если скрыт -->
    <div id="popup_canvas" :style="{ display: showCanvasPopup ? 'block' : 'none', position: 'fixed', zIndex: showCanvasPopup ? 10000 : -1 }">
      <div style="text-align: center">
        Выберите фактуру:<br>
        <select id="select_facture" class="form-control inputbox"></select><br>
        Выберите производителя:<br>
        <select id="select_manufacturer" class="form-control inputbox"></select><br>
        <button id="btn_okSelectCanvas" class="sketch_hud btn btn-gm" style="margin-right: 10px;">Ок</button>
        <button id="btn_cancelSelectCanvas" class="sketch_hud btn btn-gm">Отмена</button>
      </div>
    </div>
    
    <!-- Popup для выбора цвета (нужно для sketch.js) -->
    <!-- Всегда присутствует в DOM для sketch.js, даже если скрыт -->
    <div id="popup_canvasColor" :style="{ display: showCanvasColorPopup ? 'block' : 'none', position: 'fixed', zIndex: showCanvasColorPopup ? 10000 : -1 }">
      <div style="text-align: center">
        Выберите цвет:<br>
        <div class="container-colors" id="container_colors"></div>
        <button id="btn_okSelectColor" class="sketch_hud btn btn-gm" style="margin-right: 10px;">Ок</button>
        <button id="btn_cancelSelectColor" class="sketch_hud btn btn-gm">Отмена</button>
      </div>
    </div>
    
    <!-- Форма для чертежа -->
    <form method="POST" action="/" style="display: none" id="form_url">
      <input type="hidden" value="0" id="changes">
      <input type="hidden" value="1" id="internet">
      <input type="hidden" value="" id="id_table">
      <input type="hidden" value="" id="manufacturer_id">
      <input type="hidden" value="" id="texture_id">
      <input type="hidden" value="" id="color_id">
      <input name="texturesData" id="texturesData" value="" type="hidden">
      <input name="texture" id="texture" value="" type="hidden">
      <input name="color" id="color" value="" type="hidden">
      <input name="manufacturer" id="manufacturer" value="" type="hidden">
      <input name="walls" id="walls" value="" type="hidden">
      <input name="width" id="width" :value="widthData" type="hidden">
      <input name="calc_id" id="calc_id" value="208331" type="hidden">
      <input name="n4" id="n4" value="" type="hidden">
      <input name="n5" id="n5" value="" type="hidden">
      <input name="n9" id="n9" value="" type="hidden">
      <input name="triangulator_pro" id="triangulator_pro" value="0" type="hidden">
      <input name="type_url" id="type_url" value="&type=calculator" type="hidden">
      <input name="subtype_url" id="subtype_url" value="&subtype=precalc" type="hidden">
      <input name="precalculation" id="precalculation" value="" type="hidden">
      <input name="addition" id="addition" value="" type="hidden">
      <input name="device" id="device" value="" type="hidden">
      <input name="api" id="api" value="" type="hidden">
      <input name="latitude" id="latitude" value="" type="hidden">
      <input name="longitude" id="longitude" value="" type="hidden">
      <input name="advt" id="advt" value="" type="hidden">
      <input name="user_url" id="user_url" value="" type="hidden">
    </form>

    <!-- Popup клиента -->
        <div id="popup_client" :style="{ display: isClientPopupVisible ? 'block' : 'none', position: 'fixed', zIndex: 10000 }">
          <div style="text-align: center">
            <input type="hidden" id="client_id" v-model="clientId" ref="clientIdInput">
            Клиент:<br>
            <input type="text" id="client" v-model="client.name"><br>
            Телефон клиента:<br>
            <input type="text" id="client_phone" v-model="client.phone" v-mask="'+7 (999) 999-99-99'"><br>
            Адрес клиента:<br>
            <input type="text" id="client_adress" v-model="client.adress" style="margin-bottom: 10px"><br>
            Помещение:<br>
            <select id="select_client" class="form-control inputbox" v-model="client.room_id" ref="roomSelect">
          <option value="">Выберите помещение</option>
          <template v-if="rooms.length > 0">
            <option v-for="room in rooms" :key="'room-' + room.id" :value="room.id">
              {{ room.name }}
            </option>
          </template>
          <option v-else value="" disabled>Нет доступных помещений</option>
        </select>
        <br>
        <button id="btn_client_select" class="sketch_hud btn btn-gm" @click="showClientSelect" style="margin-right: 10px;">Клиенты</button>
        <button id="btn_client" class="sketch_hud btn btn-gm" @click="handleNewClient">Новый заказ</button>
      </div>
    </div>

    <!-- Popup выбора комнат -->
    <div id="popup_get_rooms" :style="{ display: showGetRoomsPopup ? 'block' : 'none', position: 'fixed', zIndex: showGetRoomsPopup ? 10000 : -1 }">
      <div style="text-align: center">
        <input type="text" id="input_get_rooms" v-model="newRoomName">
        <br><br>
        <button id="btn_get_rooms" class="sketch_hud btn btn-gm" @click="handleGetRooms">Ок</button>
        <button id="btn_cancel_get_rooms" class="sketch_hud btn btn-gm" @click="showGetRoomsPopup = false">Отмена</button>
      </div>
    </div>

    <!-- Popup выбора клиента -->
    <div id="popup_client_select" :style="{ display: showClientSelectPopup ? 'block' : 'none', position: 'fixed', zIndex: showClientSelectPopup ? 10000 : -1 }">
      <div style="text-align: center">
        <span class="selectClient">Выберите клиента:</span><br>
        <select id="get_select_client" class="form-control inputbox" v-model="selectedClientId">
          <option value="">Выберите клиента</option>
          <option v-for="client in availableClients" :key="client.id" :value="client.id" :data-adress="client.adress_id">
            {{ client.name }} - {{ client.phone }}
          </option>
        </select>
        <br>
        <button id="btn_select_client_adress" class="sketch_hud btn btn-gm" @click="toggleClientSelectMode" style="margin-right: 10px;">По адресу</button>
        <button id="btn_select_client" class="sketch_hud btn btn-gm" @click="handleSelectClient" style="margin-right: 10px;">Ок</button>
        <button id="btn_cancel_select_client" class="sketch_hud btn btn-gm" @click="handleCancelSelectClient">Отмена</button>
      </div>
    </div>

    <!-- Preloader -->
    <div id="preloader" v-show="showPreloader" style="z-index: 99999" class="PRELOADER_GM PRELOADER_GM_OPACITY">
      <div class="PRELOADER_BLOCK"></div>
      <img :src="'/calc-assets/images/GM_R_HD.png'" class="PRELOADER_IMG">
    </div>

    <!-- Форма данных -->
    <form method="POST" action="/calc/api/sketch" style="display: none" id="form_data">
      <input name="n4" id="input_n4" value="0.00" placeholder="Площадь" type="hidden">
      <input name="n5" id="input_n5" value="0.00" placeholder="Периметр" type="hidden">
      <input name="n9" id="input_n9" value="" placeholder="Углы" type="hidden">
    </form>

    <!-- Popup выбора режима диагоналей -->
    <!-- Всегда в DOM для sketch.js - управляется напрямую через DOM, синхронизация с Vue через MutationObserver -->
    <div id="popup2" style="display: none; position: fixed; z-index: 10000;">
      <div style="text-align: center">
        <p>Выберите режим построения диагоналей.</p>
        <button id="triangulate_auto" class="sketch_hud btn btn-gm" style="margin-right: 10px;">Автоматический</button>
        <button id="triangulate_manual" class="sketch_hud btn btn-gm">Ручной</button>
      </div>
    </div>

    <!-- Popup координат -->
    <!-- Всегда в DOM для sketch.js -->
    <div id="popup_coordinates" :style="{ display: showCoordinatesPopup ? 'block' : 'none', position: 'absolute', zIndex: showCoordinatesPopup ? 1000 : -1 }">
      <div style="text-align: center">
        <p>Вставить координаты чертежа:</p>
        <p><textarea id="textarea_coordinates" v-model="coordinatesText"></textarea></p>
        <button id="coordinates_ok" class="sketch_hud btn btn-gm" @click="handleCoordinatesOk">Ок</button>
        <button id="coordinates_cancel" class="sketch_hud btn btn-gm" @click="showCoordinatesPopup = false">Отмена</button>
      </div>
    </div>

    <!-- Popup построения -->
    <!-- Всегда в DOM для sketch.js -->
    <div id="popup_build" :style="{ display: showBuildPopup ? 'block' : 'none', position: 'absolute', zIndex: showBuildPopup ? 1000 : -1 }">
      <div style="text-align: center">
        <div class="row" style="text-align: right;">
          <div class="col-md-8 col-xs-8" style="padding-right: 0px; margin-top: 6px;">
            <label>Введите кол-во стен:</label>
          </div>
          <div class="col-md-3 col-xs-3">
            <input id="input_walls_count" class="form-control" maxlength="3" v-model.number="wallsCount">
          </div>
        </div>
        <div style="max-height: 300px; overflow-y: auto; margin-top: 6px;">
          <table class="table-build">
            <thead><tr><th>Стена</th><th>Длина</th><th>Крив. Лин.</th></tr></thead>
            <tbody id="tbody_build_walls"></tbody>
          </table>
          <hr>
          <table class="table-build">
            <thead><tr><th>Диагональ</th><th>Длина</th></tr></thead>
            <tbody id="tbody_build_diags"></tbody>
          </table>
        </div>
        <button id="btn_build_ok" class="sketch_hud btn btn-gm" @click="handleBuildOk">Ок</button>
        <button id="btn_build_cancel" class="sketch_hud btn btn-gm" @click="showBuildPopup = false">Отмена</button>
      </div>
    </div>

    <!-- Popup внутреннего выреза -->
    <!-- Всегда в DOM для sketch.js -->
    <div id="popup_innerCutout" :style="{ display: showInnerCutoutPopup ? 'block' : 'none', position: 'absolute', zIndex: showInnerCutoutPopup ? 1000 : -1 }">
      <div style="text-align: center">
        <p>Выберите фигуру для внутреннего выреза.</p>
        <button class="sketch_hud btn btn-gm" id="ellipse" style="width: 200px;" @click="handleInnerCutout('ellipse')">Овал/Круг</button><br>
        <button class="sketch_hud btn btn-gm" id="rectangle" style="margin-top: 10px; width: 200px;" @click="handleInnerCutout('rectangle')">Прямоугольник/Квадрат</button><br>
        <button class="sketch_hud btn btn-gm" id="rhomb" style="margin-top: 10px; width: 200px;" @click="handleInnerCutout('rhomb')">Ромб</button><br>
        <button id="btn_figure_cancel" class="sketch_hud btn btn-danger" style="margin-top: 10px; width: 200px;" @click="showInnerCutoutPopup = false">Отмена</button>
      </div>
    </div>

    <!-- Popup уровня -->
    <!-- Всегда в DOM для sketch.js -->
    <div id="popup_level" :style="{ display: showLevelPopup ? 'block' : 'none', position: 'absolute', zIndex: showLevelPopup ? 1000 : -1 }">
      <div style="text-align: center">
        <p>Выберите вид потолка.</p>
        <button id="btn_level1" class="sketch_hud btn btn-gm" @click="handleLevel(1)">Простой</button>
        <button id="btn_level2" class="sketch_hud btn btn-gm" @click="handleLevel(2)">Двухуровневый</button>
      </div>
    </div>

    <!-- Canvas редактор -->
    <div class="tar">
      <div id="sketch_editor" class="sketch_window">
        <button class="sketch_hud btn btn-gm" id="hamburger" style="margin-left: 10px;" @click="toggleMenu">
          <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
        <label class="line_check btn btn-gm">
          <input id="useLine" type="checkbox" class="check" v-model="useLine"><span></span>
        </label>
        <button class="sketch_hud btn btn-gm" id="cancelLastAction" @click="cancelLastAction">
          <i class="fas fa-undo" aria-hidden="true"></i>
        </button>
        <button class="sketch_hud btn btn-gm" id="reset" @click="resetCanvas">
          <i class="fas fa-eraser" aria-hidden="true"></i>
        </button>
        <button class="sketch_hud btn btn-gm" id="back" @click="closeSketch">
          <i class="fas fa-times" aria-hidden="true"></i>
        </button>
      </div>

      <div class="div_canvas" style="width: calc(100% - 190px);">
        <div id="menu" v-show="showMenu">
          <label class="curve_check btn btn-gm">
            <input type="checkbox" id="curve" v-model="curve"><span></span>
          </label><br>
          <label class="arc_check btn btn-gm">
            <input type="checkbox" id="arc" v-model="arc"><span></span>
          </label><br>
          <button class="sketch_hud btn btn-gm" id="btn_inner_cutout" @click="showInnerCutoutPopup = true">
            <i class="fas fa-cut" aria-hidden="true"></i>
          </button><br>
          <button class="sketch_hud btn btn-gm" id="btn_build_by_lengths" @click="showBuildPopup = true">
            <i class="fas fa-drafting-compass"></i>
          </button><br>
          <button class="sketch_hud btn btn-gm" id="btn_paste_coordinates" @click="showCoordinatesPopup = true">
            <i class="fas fa-ruler-combined"></i>
          </button>
        </div>
        <canvas 
          id="myCanvas" 
          ref="canvas"
          resize 
          width="1166" 
          height="495"
          :style="canvasStyle"
        ></canvas>
      </div>

      <div id="sketch_editor2" class="sketch_window" style="width: 180px;">
        <div style="text-align: center">
          <label class="btn btn-gm line_check">
            <input id="useLine2" type="checkbox" v-model="useLine"><span></span>
          </label>
          <label class="btn btn-gm curve_check">
            <input type="checkbox" id="curve2" v-model="curve"><span></span>
          </label>
          <label class="btn btn-gm arc_check">
            <input type="checkbox" id="arc2" v-model="arc"><span></span>
          </label>
          <button class="sketch_hud btn btn-gm" id="back2" @click="closeSketch">
            <i class="fas fa-times" aria-hidden="true"></i>
          </button>
          <br>
          <button class="sketch_hud btn btn-gm" id="btn_inner_cutout2" @click="showInnerCutoutPopup = true">
            <i class="fas fa-cut" aria-hidden="true"></i>
          </button>
          <button class="sketch_hud btn btn-gm" id="cancelLastAction2" @click="cancelLastAction">
            <i class="fas fa-undo" aria-hidden="true"></i> Отмена
          </button>
          <br>
          <button class="sketch_hud btn btn-gm" id="reset2" @click="resetCanvas">
            <i class="fas fa-eraser" aria-hidden="true"></i> Очистить
          </button>
          <button class="sketch_hud btn btn-gm" id="btn_build_by_lengths2" @click="showBuildPopup = true" style="margin-right: 10px;">
            <i class="fas fa-drafting-compass"></i>
          </button>
          <button class="sketch_hud btn btn-gm" id="btn_paste_coordinates2" @click="showCoordinatesPopup = true">
            <i class="fas fa-ruler-combined"></i>
          </button><br>
          <button id="close_sketch2" class="sketch_hud btn btn-gm" @click="saveAndClose">
            <i class="far fa-save" aria-hidden="true"></i> Сохранить и закрыть
          </button>
        </div>
      </div>
    </div>

    <!-- NumPad для мобильных -->
    <!-- Всегда в DOM для sketch.js -->
    <div id="window" :style="{ display: showNumPad ? 'block' : 'none', position: 'fixed', zIndex: showNumPad ? 10000 : -1 }">
      <div style="text-align: center">
        <table col="5" id="numpadMobile" class="numpad">
          <tbody>
            <tr>
              <td><button class="but_num" id="num1" @click="numPadInput('1')">1</button></td>
              <td><button class="but_num" id="num2" @click="numPadInput('2')">2</button></td>
              <td><button class="but_num" id="num3" @click="numPadInput('3')">3</button></td>
              <td colspan="2">
                <input name="newLength" id="newLength" v-model="newLength" placeholder="Длина" type="text" readonly>
              </td>
            </tr>
            <tr>
              <td><button class="but_num" id="num4" @click="numPadInput('4')">4</button></td>
              <td><button class="but_num" id="num5" @click="numPadInput('5')">5</button></td>
              <td><button class="but_num" id="num6" @click="numPadInput('6')">6</button></td>
              <td><button class="but_num" id="numback" @click="numPadBack"><i class="fas fa-arrow-left"></i></button></td>
              <td><button class="but_num" id="ok" @click="numPadOk"><i class="fas fa-check"></i></button></td>
            </tr>
            <tr>
              <td><button class="but_num" id="num7" @click="numPadInput('7')">7</button></td>
              <td><button class="but_num" id="num8" @click="numPadInput('8')">8</button></td>
              <td><button class="but_num" id="num9" @click="numPadInput('9')">9</button></td>
              <td><button class="but_num" id="num0" @click="numPadInput('0')">0</button></td>
              <td><button class="but_num" id="comma" @click="numPadInput('.')">.</button></td>
            </tr>
          </tbody>
        </table>
        <!-- NumPad для монитора -->
        <table col="3" id="numpadMonitor" class="numpad">
          <tbody>
            <tr>
              <td colspan="2">
                <input name="newLength" id="newLength2" v-model="newLength" placeholder="Длина" type="text" readonly>
              </td>
              <td>
                <button class="but_num" id="ok2"><i class="fas fa-check"></i></button>
              </td>
            </tr>
            <tr>
              <td><button class="but_num" id="num12" @click="numPadInput('1')">1</button></td>
              <td><button class="but_num" id="num22" @click="numPadInput('2')">2</button></td>
              <td><button class="but_num" id="num32" @click="numPadInput('3')">3</button></td>
            </tr>
            <tr>
              <td><button class="but_num" id="num42" @click="numPadInput('4')">4</button></td>
              <td><button class="but_num" id="num52" @click="numPadInput('5')">5</button></td>
              <td><button class="but_num" id="num62" @click="numPadInput('6')">6</button></td>
            </tr>
            <tr>
              <td><button class="but_num" id="num72" @click="numPadInput('7')">7</button></td>
              <td><button class="but_num" id="num82" @click="numPadInput('8')">8</button></td>
              <td><button class="but_num" id="num92" @click="numPadInput('9')">9</button></td>
            </tr>
            <tr>
              <td><button class="but_num" id="comma2" @click="numPadInput('.')">.</button></td>
              <td><button class="but_num" id="num02" @click="numPadInput('0')">0</button></td>
              <td><button class="but_num" id="numback2" @click="numPadBack"><i class="fas fa-arrow-left"></i></button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div style="text-align: center">
      <button id="close_sketch" class="sketch_hud btn btn-gm" @click="saveAndClose">
        <i class="far fa-save" aria-hidden="true"></i> Сохранить и закрыть
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, onBeforeUnmount, watch } from 'vue'
import { useAppStore } from '../stores/appStore'
import { useClients } from '../composables/useClients'
import { useSketch } from '../composables/useSketch'
import { noty } from '../utils/noty'
import { initSketch } from '../utils/sketchInit'

const store = useAppStore()
const { saveClient, getClients, clients, loading: clientsLoading } = useClients()
const { saveSketch: saveSketchAPI, loading: savingSketch } = useSketch()

// State
const showClientPopup = ref(true)
const showGetRoomsPopup = ref(false)
const showClientSelectPopup = ref(false)
const showPreloader = ref(false)
const showTriangulatePopup = ref(false)
const showCoordinatesPopup = ref(false)
const showBuildPopup = ref(false)
const showInnerCutoutPopup = ref(false)
const showLevelPopup = ref(false)
const showCanvasPopup = ref(false)
const showCanvasColorPopup = ref(false)
const showMenu = ref(false)
const showMobileMenu = ref(false)
const showNumPad = ref(false)

const client = ref({
  name: '',
  phone: '',
  adress: '',
  room_id: ''
})
const clientId = ref('')
const selectedClientId = ref('')
const newRoomName = ref('')
const coordinatesText = ref('')
const wallsCount = ref(0)
const newLength = ref('')
const useLine = ref(true)
const curve = ref(false)
const arc = ref(false)

const widthData = ref('[{"id":"146","width":"500","price":"165.00"},{"id":"143","width":"450","price":"165.00"},{"id":"140","width":"400","price":"165.00"},{"id":"137","width":"360","price":"110.00"},{"id":"1477","width":"340","price":"110.00"},{"id":"132","width":"320","price":"110.00"},{"id":"951","width":"300","price":"110.00"},{"id":"129","width":"270","price":"110.00"},{"id":"125","width":"240","price":"110.00"},{"id":"921","width":"220","price":"110.00"},{"id":"120","width":"200","price":"110.00"},{"id":"115","width":"150","price":"110.00"}]')

// Реактивная переменная для отслеживания размера окна
const windowWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 0)
const windowHeight = ref(typeof window !== 'undefined' ? window.innerHeight : 0)

// Вычисляемый стиль для canvas - сразу на всю ширину за минусом sketch_editor2
const canvasStyle = computed(() => {
  if (windowWidth.value && windowHeight.value) {
    const isMobile = windowWidth.value <= windowHeight.value
    if (isMobile) {
      return {
        '-webkit-user-drag': 'none',
        'user-select': 'none',
        '-webkit-tap-highlight-color': 'rgba(0, 0, 0, 0)',
        'height': `${windowHeight.value - 116}px`,
        'width': `${windowWidth.value}px`,
        'resize': 'both',
        'touch-action': 'none',
        'pointer-events': 'auto'
      }
    } else {
      // Для мониторов: ширина = ширина окна - 200px (190px для sketch_editor2 + 10px отступ)
      const canvasWidth = windowWidth.value - 200
      return {
        '-webkit-user-drag': 'none',
        'user-select': 'none',
        '-webkit-tap-highlight-color': 'rgba(0, 0, 0, 0)',
        'height': `${windowHeight.value}px`,
        'width': `${canvasWidth}px`,
        'resize': 'both',
        'touch-action': 'none',
        'pointer-events': 'auto'
      }
    }
  }
  // Fallback для SSR
  return {
    '-webkit-user-drag': 'none',
    'user-select': 'none',
    '-webkit-tap-highlight-color': 'rgba(0, 0, 0, 0)',
    'height': '495px',
    'width': 'calc(100% - 200px)',
    'resize': 'both',
    'touch-action': 'none',
    'pointer-events': 'auto'
  }
})

// Используем computed для отслеживания изменений store.rooms
// store.rooms - это ref из composable, поэтому напрямую используем .value
// Vue автоматически отслеживает изменения в ref через .value в computed
const rooms = computed(() => {
  console.log('Computed rooms: вызывается, store.rooms =', store.rooms)
  
  // rooms из store это ref из composable
  if (!store.rooms) {
    console.warn('Computed rooms: store.rooms is null/undefined')
    return []
  }
  
  const roomsList = store.rooms.value || []
  console.log('Computed rooms: roomsList =', roomsList, 'length =', roomsList?.length)
  
  // Убеждаемся, что это массив
  if (!Array.isArray(roomsList)) {
    console.warn('Computed rooms: roomsList is not an array', typeof roomsList, roomsList)
    return []
  }
  
  // Фильтруем и нормализуем данные - всегда возвращаем массив (даже пустой)
  const normalized = roomsList
    .filter(room => room && room.id)
    .map(room => ({
      id: room.id,
      name: room.name || ('Помещение #' + room.id),
      description: room.description || '',
      client_address_id: room.client_address_id || null,
    }))
  
  console.log('Computed rooms: normalized =', normalized, 'length =', normalized.length)
  return normalized
})
const availableClients = computed(() => {
  // Используем clients из useClients composable
  if (Array.isArray(clients.value) && clients.value.length > 0) {
    return clients.value
  }
  // Fallback на store.userClient если clients пуст
  if (Array.isArray(store.userClient?.value || store.userClient)) {
    return store.userClient?.value || store.userClient
  }
  return []
})

// Проверяем, определен ли клиент
const isClientDefined = computed(() => {
  return !!(clientId.value || (client.value.name && client.value.phone && client.value.adress))
})

// Всегда показывать popup_client, если клиент не определен
const isClientPopupVisible = computed(() => {
  // Если popup выбора клиента показан, скрываем popup_client
  if (showClientSelectPopup.value) {
    return false
  }
  // Показываем popup_client, если клиент не определен или явно установлен showClientPopup
  return showClientPopup.value || !isClientDefined.value
})

const canvas = ref(null)

// Methods
const handleNewClient = () => {
  // Проверяем, что все поля заполнены
  if (!client.value.name || !client.value.phone || !client.value.adress || !client.value.room_id) {
    noty('warning', 'Заполните все поля: имя, телефон, адрес и помещение')
    return
  }
  
  const result = saveClient({
    name: client.value.name,
    phone: client.value.phone,
    adress: client.value.adress,
    room_id: client.value.room_id
  })
  
  if (result) {
    // После успешного сохранения клиента, скрываем popup
    // Но только если клиент действительно определен
    if (isClientDefined.value) {
      showClientPopup.value = false
    }
  }
}

const showClientSelect = () => {
  showClientSelectPopup.value = true
  showClientPopup.value = false
}

const handleSelectClient = () => {
  // Логика выбора клиента
  if (selectedClientId.value) {
    // Найти выбранного клиента и заполнить данные
    const selectedClient = availableClients.value.find(c => c.id == selectedClientId.value)
    if (selectedClient) {
      client.value.name = selectedClient.name || ''
      client.value.phone = selectedClient.phone || ''
      clientId.value = selectedClient.id
    }
  }
  showClientSelectPopup.value = false
  showClientPopup.value = true
}

const handleCancelSelectClient = () => {
  // При отмене показываем popup_client, так как клиент не выбран
  showClientSelectPopup.value = false
  showClientPopup.value = true
}

const toggleClientSelectMode = () => {
  // Переключение режима выбора
}

const handleGetRooms = () => {
  // Логика создания новой комнаты
  showGetRoomsPopup.value = false
}

const handleCoordinatesOk = () => {
  showCoordinatesPopup.value = false
  // Логика вставки координат
}

const handleBuildOk = () => {
  showBuildPopup.value = false
  // Логика построения по длинам
}

const handleInnerCutout = (type) => {
  showInnerCutoutPopup.value = false
  // Логика внутреннего выреза
}

const handleLevel = (level) => {
  showLevelPopup.value = false
  // Логика выбора уровня
}

const toggleMenu = () => {
  showMenu.value = !showMenu.value
}

const cancelLastAction = () => {
  // Отмена последнего действия
}

const resetCanvas = () => {
  // Очистка canvas
}

const closeSketch = () => {
  // Закрытие редактора
}

const saveAndClose = async () => {
  try {
    // Проверяем, что клиент и помещение выбраны
    if (!client.value.room_id) {
      noty('warning', 'Необходимо выбрать помещение')
      return
    }
    
    if (!clientId.value && (!client.value.name || !client.value.phone || !client.value.adress)) {
      noty('warning', 'Необходимо заполнить данные клиента или выбрать существующего')
      return
    }
    
    // Показываем прелоадер при сохранении
    showPreloader.value = true
    
    // Проверяем, что чертеж готов к сохранению
    if (window.ready === false || window.inner_cutout_bool === true) {
      noty('warning', 'Чертеж не достроен!')
      showPreloader.value = false
      return
    }
    
    // Получаем данные из sketch.js
    // Используем глобальные переменные из sketch.js: lines_sort, diags, text_points, inner_cutouts, lightingArr
    let drawingData = null
    let calcImg = null
    
    try {
      // Проверяем доступность необходимых глобальных переменных и функций
      if (typeof window.sketch === 'undefined' || !window.sketch) {
        throw new Error('Sketch не инициализирован')
      }
      
      // Собираем drawing_data напрямую из глобальных переменных sketch.js
      // Используем тот же подход, что в save_lights_position()
      const sketch = window.sketch
      
      // Используем функцию getDrawingDataAndImage если доступна, иначе собираем вручную
      if (typeof window.getDrawingDataAndImage === 'function') {
        try {
          const dataResult = window.getDrawingDataAndImage()
          drawingData = dataResult.drawing_data || drawingData
          calcImg = dataResult.calc_img || calcImg
        } catch (e) {
          console.warn('Не удалось использовать getDrawingDataAndImage, собираем данные вручную:', e)
        }
      }
      
      // Если drawing_data еще не собран, собираем вручную
      if (!drawingData) {
        // Получаем массивы из глобальных переменных
        const lines_sort = window.lines_sort || []
        const diag_sort = window.diag_sort || window.diags || []
        const text_points = window.text_points || []
        const inner_cutouts = window.inner_cutouts || []
        const lightingArr = window.lightingArr || []
        const polotna = window.polotna || []
        const seam_lines = window.seam_lines || []
        
        // Собираем drawing_data
        const j_walls = []
        const j_diags = []
        const j_text_points = []
        const j_inner_cutouts = []
        const j_lightingArr = []
        const j_polotna = []
        const j_seams = []
        
        // Экспортируем стены
        for (let key = lines_sort.length; key--;) {
          const wall = lines_sort[key]
          if (wall && typeof wall.exportJSON === 'function') {
            wall.data = wall.data || {}
            wall.data.text = undefined // Удаляем текст из данных
            j_walls[key] = wall.exportJSON({asString: false})
          }
        }
        
        // Экспортируем диагонали
        for (let key = diag_sort.length; key--;) {
          const diag = diag_sort[key]
          if (diag && typeof diag.exportJSON === 'function') {
            diag.data = diag.data || {}
            diag.data.text = undefined
            j_diags[key] = diag.exportJSON({asString: false})
          }
        }
        
        // Экспортируем вершины
        for (let key = text_points.length; key--;) {
          const vertex = text_points[key]
          if (vertex && typeof vertex.exportJSON === 'function') {
            j_text_points[key] = vertex.exportJSON({asString: false})
          }
        }
        
        // Экспортируем внутренние вырезы
        for (let key = inner_cutouts.length; key--;) {
          const cutout = inner_cutouts[key]
          if (cutout && typeof cutout.exportJSON === 'function') {
            j_inner_cutouts[key] = cutout.exportJSON({asString: false})
          }
        }
        
        // Экспортируем освещение
        for (let key = lightingArr.length; key--;) {
          const light = lightingArr[key]
          if (light && typeof light.exportJSON === 'function') {
            j_lightingArr[key] = light.exportJSON({asString: false})
          }
        }
        
        // Экспортируем полотна
        for (let key = polotna.length; key--;) {
          const canvas = polotna[key]
          if (canvas && typeof canvas.exportJSON === 'function') {
            const canvasData = canvas.exportJSON({asString: false})
            // Добавляем cuts_data и coordinates, если есть
            if (canvas.data && canvas.data.cuts) {
              canvasData.cuts = canvas.data.cuts
            }
            if (canvas.data && canvas.data.coordinates) {
              canvasData.coordinates = canvas.data.coordinates
            }
            j_polotna[key] = canvasData
          }
        }
        
        // Экспортируем швы
        for (let key = seam_lines.length; key--;) {
          const seam = seam_lines[key]
          if (seam && typeof seam.exportJSON === 'function') {
            seam.data = seam.data || {}
            seam.data.text = undefined
            j_seams[key] = seam.exportJSON({asString: false})
          }
        }
        
        // Формируем drawing_data объект
        drawingData = {
          walls: j_walls.filter(Boolean),
          diags: j_diags.filter(Boolean),
          vertices: j_text_points.filter(Boolean),
          innerCutouts: j_inner_cutouts.filter(Boolean),
          lights: j_lightingArr.filter(Boolean),
          polotna: j_polotna.filter(Boolean),
          seams: j_seams.filter(Boolean)
        }
      }
      
      // Генерируем SVG изображение
      if (sketch && typeof sketch.generateSVG === 'function') {
        try {
          calcImg = sketch.generateSVG(1, text_points, lines_sort, diag_sort, inner_cutouts, lightingArr)
          
          // Кодируем SVG в base64 (если еще не закодирован)
          if (calcImg && typeof calcImg === 'string' && !calcImg.startsWith('data:')) {
            // Если это обычная SVG строка, кодируем в base64
            calcImg = btoa(unescape(encodeURIComponent(calcImg)))
          } else if (calcImg && typeof calcImg === 'string' && calcImg.startsWith('data:image/svg+xml;base64,')) {
            // Если уже base64 с префиксом, убираем префикс
            calcImg = calcImg.replace('data:image/svg+xml;base64,', '')
          }
        } catch (e) {
          console.warn('Не удалось сгенерировать SVG:', e)
          calcImg = null
        }
      }
      
      // Сохраняем в глобальные переменные для совместимости
      window.drawing_data = drawingData
      window.calc_img = calcImg
      
      // Получаем optimized_drawing_data из sketch.js, если доступен
      let optimizedDrawingData = null
      if (typeof window.getOptimizedDrawingData === 'function') {
        try {
          optimizedDrawingData = window.getOptimizedDrawingData()
        } catch (e) {
          console.warn('Не удалось получить optimized_drawing_data:', e)
        }
      } else if (window.optimized_drawing_data) {
        optimizedDrawingData = window.optimized_drawing_data
      }
      
    } catch (e) {
      console.error('Ошибка при получении данных из sketch.js:', e)
      
      // Пробуем использовать существующие глобальные переменные как fallback
      if (window.drawing_data) {
        if (typeof window.drawing_data === 'string') {
          drawingData = JSON.parse(window.drawing_data)
        } else {
          drawingData = window.drawing_data
        }
      }
      
      if (window.calc_img) {
        calcImg = window.calc_img
        // Убираем префикс data:image/svg+xml;base64, если есть
        if (typeof calcImg === 'string' && calcImg.startsWith('data:image/svg+xml;base64,')) {
          calcImg = calcImg.replace('data:image/svg+xml;base64,', '')
        }
      }
      
      // Если все еще нет данных, показываем ошибку
      if (!drawingData && !calcImg) {
        noty('error', 'Ошибка при подготовке данных чертежа: ' + e.message)
        showPreloader.value = false
        return
      }
    }
    
    // Собираем данные из формы
    const formData = {
      // ID расчета (из формы или генерируем новый)
      calc_id: document.getElementById('calc_id')?.value || null,
      
      // Данные клиента и помещения
      client_id: clientId.value || null,
      room_id: parseInt(client.value.room_id) || null,
      
      // Параметры комнаты из формы
      n4: parseFloat(document.getElementById('n4')?.value) || null,
      n5: parseFloat(document.getElementById('n5')?.value) || null,
      n9: parseInt(document.getElementById('n9')?.value) || null,
      
      // Параметры материала из формы
      texture_id: parseInt(document.getElementById('texture_id')?.value) || null,
      manufacturer_id: parseInt(document.getElementById('manufacturer_id')?.value) || null,
      color_id: parseInt(document.getElementById('color_id')?.value) || null,
      width: parseInt(document.getElementById('width')?.value) || null,
      
      // Геометрические данные и изображение
      drawing_data: drawingData,
      calc_img: calcImg,
      
      // Оптимизированные данные чертежа (если доступны)
      optimized_drawing_data: optimizedDrawingData,
      
      // Дополнительные параметры из optimized_drawing_data для обратной совместимости
      p_usadki_final: optimizedDrawingData?.material_and_canvas?.p_usadki_final || null,
      angle_final: optimizedDrawingData?.material_and_canvas?.angle_final || null,
    }
    
    // Если клиент не выбран, но есть данные нового клиента, создаем его
    if (!formData.client_id && client.value.name && client.value.phone && client.value.adress) {
      // Сначала сохраняем клиента через useClients
      const clientSaved = saveClient({
        name: client.value.name,
        phone: client.value.phone,
        adress: client.value.adress,
        room_id: client.value.room_id
      })
      
      if (!clientSaved) {
        showPreloader.value = false
        return
      }
      
      // После сохранения клиента получаем его ID из store или создаем новый
      // TODO: Обновить логику после реализации API для создания клиента
      // Пока используем временное решение - получаем ID из localStorage или store
      const savedClients = store.userClient || []
      const newClient = savedClients.find(c => 
        c.name === client.value.name && 
        c.phone === client.value.phone
      )
      
      if (newClient) {
        formData.client_id = newClient.id
      } else {
        noty('error', 'Не удалось получить ID сохраненного клиента')
        showPreloader.value = false
        return
      }
    }
    
    // Проверяем обязательные поля перед отправкой
    if (!formData.client_id || !formData.room_id) {
      noty('error', 'Необходимо выбрать клиента и помещение')
      showPreloader.value = false
      return
    }
    
    // Отправляем данные на сервер
    const result = await saveSketchAPI(formData)
    
    if (result && result.sketch_id) {
      // Успешно сохранено
      noty('success', 'Чертеж успешно сохранен')
      
      // Обновляем calc_id в форме для следующего сохранения
      if (result.calc_id && document.getElementById('calc_id')) {
        document.getElementById('calc_id').value = result.calc_id
      }
      
      // Закрываем редактор и возвращаемся к списку чертежей
      store.currentSection = 'main1'
    } else {
      throw new Error('Не удалось сохранить чертеж')
    }
    
  } catch (error) {
    console.error('Ошибка при сохранении чертежа:', error)
    // Ошибка уже обработана в useSketch composable
    // noty будет вызван автоматически
  } finally {
    showPreloader.value = false
  }
}

const numPadInput = (value) => {
  newLength.value += value
}

const numPadBack = () => {
  newLength.value = newLength.value.slice(0, -1)
}

const numPadOk = () => {
  // Синхронизируем значение из Vue в DOM элемент для sketch.js
  const newLengthElement = document.getElementById('newLength')
  const newLength2Element = document.getElementById('newLength2')
  if (newLengthElement) {
    newLengthElement.value = newLength.value
  }
  if (newLength2Element) {
    newLength2Element.value = newLength.value
  }
  
  // Вызываем оригинальную функцию из sketch.js
  if (window.elem_button_ok_onclick && typeof window.elem_button_ok_onclick === 'function') {
    try {
      window.elem_button_ok_onclick()
    } catch (e) {
      console.error('Ошибка при вызове elem_button_ok_onclick:', e)
    }
  } else {
    // Если функция еще не определена, пробуем найти обработчик напрямую
    const ok2Element = document.getElementById('ok2')
    if (ok2Element && ok2Element.onclick) {
      try {
        ok2Element.onclick()
      } catch (e) {
        console.error('Ошибка при вызове ok2.onclick:', e)
      }
    }
  }
  
  // NumPad закроется автоматически через elem_window.style.display = 'none' в ok_enter_all()
}

onMounted(() => {
  // Показываем прелоадер при загрузке
  showPreloader.value = true
  
  // Сохраняем ссылки на элементы формы в глобальные переменные для использования в sketch.js
  nextTick(() => {
    // Принудительно применяем стили к popup_client после рендеринга
    const popupClientElement = document.getElementById('popup_client')
    if (popupClientElement) {
      popupClientElement.style.position = 'fixed'
      popupClientElement.style.zIndex = '10000'
      // display управляется через computed isClientPopupVisible
    }
    
    // Сохраняем геттеры для получения client_id и room_id в глобальные переменные
    window.getClientId = () => {
      return clientId.value || (document.getElementById('client_id')?.value || null)
    }
    window.getClientRoomId = () => {
      return client.value.room_id || (document.getElementById('select_client')?.value || null)
    }
    window.getClientData = () => {
      return {
        clientId: clientId.value || (document.getElementById('client_id')?.value || null),
        roomId: client.value.room_id || (document.getElementById('select_client')?.value || null),
        clientName: client.value.name || '',
        clientPhone: client.value.phone || '',
        clientAddress: client.value.adress || ''
      }
    }
  })
  
  // Комнаты загружаются в App.vue при монтировании, не дублируем запрос здесь
  // Просто проверяем, что данные доступны (computed rooms автоматически обновится)
  
  // Загружаем клиентов только если они еще не загружены и не идет загрузка
  if (!clients.value || clients.value.length === 0) {
    if (!clientsLoading.value) {
      getClients().catch(err => {
        console.warn('Ошибка при загрузке клиентов:', err)
      })
    }
  }
  
  // Обновляем размеры окна
  const updateWindowSize = () => {
    windowWidth.value = window.innerWidth
    windowHeight.value = window.innerHeight
  }
  updateWindowSize()
  
  // Обработчик изменения размера окна
  const handleResize = () => {
    updateWindowSize()
    // Вызываем resize_canvas если он доступен и Paper.js инициализирован
    if (typeof window.resize_canvas === 'function' && window.paper && window.paper.view) {
      try {
        window.resize_canvas()
      } catch (e) {
        console.warn('Ошибка при resize_canvas() в обработчике resize:', e)
      }
    }
  }
  window.addEventListener('resize', handleResize)
  
  // Ждем, пока DOM полностью загрузится и Paper.js будет доступен
  const initCanvas = () => {
    if (canvas.value) {
      // Передаем callback для скрытия прелоадера после успешной инициализации
      initSketch(canvas.value, () => {
        showPreloader.value = false
      })
      setupCanvasEvents(canvas.value)
      setupPopupSync()
    } else {
      // Пробуем найти canvas по ID
      const canvasElement = document.getElementById('myCanvas')
      if (canvasElement) {
        // Передаем callback для скрытия прелоадера после успешной инициализации
        initSketch(canvasElement, () => {
          showPreloader.value = false
        })
        setupCanvasEvents(canvasElement)
        setupPopupSync()
      } else {
        // Если canvas еще не создан, ждем еще
        setTimeout(initCanvas, 100)
      }
    }
  }
  
  // Настройка событий canvas для предотвращения блокировки рисования
  const setupCanvasEvents = (canvasEl) => {
    if (!canvasEl) return
    
    // Обработчик wheel для восстановления фокуса canvas
    canvasEl.addEventListener('wheel', (e) => {
      // Убеждаемся, что canvas получает фокус при zoom
      canvasEl.focus()
      // Предотвращаем скролл страницы при zoom на canvas
      if (e.target === canvasEl || canvasEl.contains(e.target)) {
        e.stopPropagation()
      }
    }, { passive: false })
    
    // Обработчик клика для восстановления фокуса
    canvasEl.addEventListener('mousedown', (e) => {
      canvasEl.focus()
    }, { passive: true })
    
    // Убеждаемся, что canvas может получать фокус
    canvasEl.setAttribute('tabindex', '0')
  }
  
  // Синхронизация popup2, popup_canvas, popup_canvasColor и window (NumPad) с Vue реактивностью
  const setupPopupSync = () => {
    // Ждем, пока все popup будут в DOM
    setTimeout(() => {
      const popup2Element = document.getElementById('popup2')
      const popupCanvasElement = document.getElementById('popup_canvas')
      const popupCanvasColorElement = document.getElementById('popup_canvasColor')
      const windowElement = document.getElementById('window')
      
      if (!popup2Element || !popupCanvasElement || !popupCanvasColorElement || !windowElement) {
        // Пробуем еще раз
        setTimeout(setupPopupSync, 200)
        return
      }
      
      // Функция для создания синхронизации popup
      const syncPopup = (element, refValue) => {
        // Отслеживаем изменения style.display через MutationObserver
        const observer = new MutationObserver((mutations) => {
          mutations.forEach((mutation) => {
            if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
              const display = element.style.display
              if (display === 'block' && !refValue.value) {
                refValue.value = true
              } else if (display === 'none' && refValue.value) {
                refValue.value = false
              }
            }
          })
        })
        
        observer.observe(element, {
          attributes: true,
          attributeFilter: ['style']
        })
        
        // Перехватываем изменения через CSSStyleDeclaration
        const originalStyle = element.style
        const styleProxy = new Proxy(originalStyle, {
          set: function(target, property, value) {
            if (property === 'display') {
              // Синхронизируем с Vue
              if (value === 'block') {
                refValue.value = true
              } else if (value === 'none') {
                refValue.value = false
              }
            }
            return Reflect.set(target, property, value)
          }
        })
        
        // Заменяем style на прокси
        try {
          Object.defineProperty(element, 'style', {
            get: function() {
              return styleProxy
            },
            configurable: true
          })
        } catch (e) {
          console.warn(`Не удалось перехватить style для ${element.id}:`, e)
        }
      }
      
      // Синхронизируем все popup
      syncPopup(popup2Element, showTriangulatePopup)
      syncPopup(popupCanvasElement, showCanvasPopup)
      syncPopup(popupCanvasColorElement, showCanvasColorPopup)
      syncPopup(windowElement, showNumPad)
      
      // Сохраняем ссылки на элементы в глобальных переменных для sketch.js
      if (!window.elem_popup2) {
        window.elem_popup2 = popup2Element
      }
      if (!window.elem_window) {
        window.elem_window = windowElement
      }
      if (!window.elem_popupCanvas) {
        window.elem_popupCanvas = popupCanvasElement
      }
      if (!window.elem_popupCanvasColor) {
        window.elem_popupCanvasColor = popupCanvasColorElement
      }
      
      // Синхронизация newLength с elem_newLength.value
      const newLengthElement = document.getElementById('newLength')
      const newLength2Element = document.getElementById('newLength2')
      
      const syncNewLength = (element) => {
        if (!element) return
        
        // Отслеживаем изменения через input события
        element.addEventListener('input', () => {
          if (element.value !== newLength.value) {
            newLength.value = element.value
          }
        })
        
        // Перехватываем изменения через value setter
        try {
          const originalValue = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value')
          
          if (originalValue && originalValue.set) {
            const originalSetter = originalValue.set
            Object.defineProperty(element, 'value', {
              get: function() {
                return originalValue.get ? originalValue.get.call(this) : this.getAttribute('value') || ''
              },
              set: function(val) {
                originalSetter.call(this, val)
                if (val !== newLength.value) {
                  newLength.value = val
                }
              },
              configurable: true
            })
          }
        } catch (e) {
          console.warn('Не удалось перехватить value для newLength:', e)
        }
      }
      
      if (newLengthElement) {
        syncNewLength(newLengthElement)
      }
      if (newLength2Element) {
        syncNewLength(newLength2Element)
      }
      
      // Также синхронизируем обратно: из Vue в DOM
      const unwatchNewLength = watch(newLength, (newVal) => {
        if (newLengthElement && newLengthElement.value !== newVal) {
          newLengthElement.value = newVal
        }
        if (newLength2Element && newLength2Element.value !== newVal) {
          newLength2Element.value = newVal
        }
      })
      
      // Сохраняем unwatch для очистки при размонтировании
      if (!window._unwatchNewLength) {
        window._unwatchNewLength = unwatchNewLength
      }
    }, 500)
  }
  
  // Ждем загрузки Paper.js и полной готовности DOM
  const waitForReady = () => {
    if (typeof window.paper === 'undefined') {
      const checkPaper = setInterval(() => {
        if (typeof window.paper !== 'undefined') {
          clearInterval(checkPaper)
          // Ждем еще немного, чтобы все элементы были в DOM
          setTimeout(initCanvas, 800)
        }
      }, 100)
    } else {
      // Ждем, чтобы все элементы Vue компонента были отрендерены
      setTimeout(initCanvas, 800)
    }
  }
  
  // Используем nextTick для ожидания рендеринга Vue
  nextTick(() => {
    waitForReady()
  })
  
  // Очистка при размонтировании
  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
  })
})
</script>

<style scoped>
/* main-2 на всю высоту без скролла */
#main-2 {
  height: 100vh;
  overflow: hidden;
  position: relative;
}

/* Убеждаемся, что canvas получает события мыши */
#myCanvas {
  touch-action: none;
  pointer-events: auto;
  -webkit-user-select: none;
  user-select: none;
}

/* NumPad (window) должен быть поверх sketch_editor2 */
#window {
  z-index: 10000 !important;
  position: fixed !important;
}

/* sketch_editor2 должен быть ниже NumPad */
#sketch_editor2 {
  z-index: 10;
  position: absolute;
}
</style>
