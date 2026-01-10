// Инициализация sketch canvas с paper.js
export function initSketch(canvasElement, onReadyCallback) {
  if (!canvasElement) {
    console.warn('Canvas element not provided')
    return
  }

  // Ждем, пока Paper.js загрузится
  if (typeof window.paper === 'undefined') {
    console.warn('Paper.js не загружен, ожидание...')
    setTimeout(() => initSketch(canvasElement, onReadyCallback), 100)
    return
  }

  try {
    // Получаем canvas элемент
    let canvas = null
    if (canvasElement instanceof HTMLCanvasElement) {
      canvas = canvasElement
    } else if (typeof canvasElement === 'string') {
      canvas = document.getElementById(canvasElement)
    } else if (canvasElement.id) {
      canvas = document.getElementById(canvasElement.id)
    } else {
      canvas = document.getElementById('myCanvas')
    }

    if (!canvas) {
      console.error('Canvas элемент не найден')
      return
    }

    // Вызываем сохраненный callback из sketch.js если он есть
    if (window.SKETCH_READY_CALLBACK && typeof window.SKETCH_READY_CALLBACK === 'function') {
      setTimeout(() => {
        try {
          // Сохраняем оригинальный paper.setup
          const originalPaperSetup = window.paper.setup.bind(window.paper)
          
          // Перехватываем paper.setup чтобы использовать правильный canvas
          let setupCalled = false
          window.paper.setup = function(canvasArg) {
            if (typeof canvasArg === 'string' && canvasArg === 'myCanvas') {
              const realCanvas = canvas || document.getElementById('myCanvas')
              if (realCanvas) {
                console.log('paper.setup перехвачен, используется реальный canvas элемент')
                const result = originalPaperSetup(realCanvas)
                setupCalled = true
                // Восстанавливаем оригинальный setup после первого вызова
                window.paper.setup = originalPaperSetup
                return result
              }
            }
            const result = originalPaperSetup(canvasArg)
            setupCalled = true
            return result
          }
          
          // Временно включаем автоинициализацию для выполнения callback
          const wasAutoInit = window.SKETCH_AUTO_INIT
          window.SKETCH_AUTO_INIT = true
          
          // Вызываем callback - он содержит весь код инициализации
          window.SKETCH_READY_CALLBACK()
          
          // Возвращаем предыдущее значение
          window.SKETCH_AUTO_INIT = wasAutoInit
          
          console.log('Callback из sketch.js вызван успешно')
          
          // Проверяем, что paper.view существует и вызываем draw()
          let drawAttempts = 0
          const maxDrawAttempts = 5
          const tryDraw = () => {
            drawAttempts++
            if (window.paper && window.paper.view) {
              try {
                if (typeof window.resize_canvas === 'function') {
                  try {
                    window.resize_canvas()
                  } catch (e) {
                    console.warn('Ошибка при resize_canvas():', e)
                  }
                }
                
                window.paper.view.draw()
                console.log('Paper.js view.draw() вызван успешно')
                if (onReadyCallback && typeof onReadyCallback === 'function') {
                  onReadyCallback()
                }
              } catch (e) {
                console.warn('Ошибка при вызове paper.view.draw():', e)
              }
            } else if (drawAttempts < maxDrawAttempts) {
              setTimeout(tryDraw, 100 * drawAttempts)
            } else {
              console.warn('paper.view не создан после', maxDrawAttempts, 'попыток')
              if (onReadyCallback && typeof onReadyCallback === 'function') {
                onReadyCallback()
              }
            }
          }
          setTimeout(tryDraw, 50)
          
        } catch (error) {
          console.error('Ошибка при вызове callback из sketch.js:', error)
          if (onReadyCallback && typeof onReadyCallback === 'function') {
            onReadyCallback()
          }
        }
      }, 1200)
    } else {
      // Инициализируем вручную если callback не был сохранен
      console.log('Callback не найден, используем ручную инициализацию')
      if (window.paper && window.paper.install) {
        window.paper.install(window)
      }
      window.paper.setup(canvas)
      
      if (window.paper && window.paper.view) {
        try {
          window.paper.view.draw()
          console.log('Paper.js view.draw() вызван успешно')
          if (onReadyCallback && typeof onReadyCallback === 'function') {
            onReadyCallback()
          }
        } catch (e) {
          console.warn('Ошибка при вызове paper.view.draw():', e)
          if (onReadyCallback && typeof onReadyCallback === 'function') {
            onReadyCallback()
          }
        }
      } else {
        if (onReadyCallback && typeof onReadyCallback === 'function') {
          onReadyCallback()
        }
      }
    }
    
    console.log('Paper.js и sketch.js инициализированы успешно')
    
  } catch (error) {
    console.error('Ошибка инициализации Paper.js:', error)
    if (onReadyCallback && typeof onReadyCallback === 'function') {
      onReadyCallback()
    }
    window.SKETCH_AUTO_INIT = false
  }
}

