<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Существующие CSS -->
    <link rel="stylesheet" href="/calc-assets/css/all.min.css">
    <link rel="stylesheet" href="/calc-assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/calc-assets/css/styles.css">
    <link rel="stylesheet" href="/calc-assets/css/noty.css">
    <link rel="stylesheet" href="/calc-assets/css/style.css">
    <link rel="stylesheet" type="text/css" href="/calc-assets/lib/slick/slick.css"/>
    <link rel="stylesheet" type="text/css" href="/calc-assets/lib/slick/slick-theme.css"/>
    
    <link rel="shortcut icon" href="/calc-assets/favicon.svg" type="image/svg+xml">
    <title>Калькулятор</title>
    <meta name="description" content="" />
    
    @vite(['resources/js/calc.js'])
</head>
<body>
    <div id="calc-app"></div>
    
    <!-- Передаем user_id в calc приложение -->
    <script>
        window.user_id = {{ auth()->id() }};
        window.showNoty = true;
    </script>
    
    <!-- Существующие скрипты, которые нужны для работы -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.8.1/jquery.min.js"></script>
    <script type="text/javascript" src="/calc-assets/js/noty.js"></script>
    <script src="/calc-assets/js/jquery.cookie.js"></script>
    <script src="/calc-assets/js/jquery.inputmask.min.js"></script>
    <script type="text/javascript" src="https://code.jquery.com/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="/calc-assets/lib/slick/slick.min.js"></script>
    
    <!-- Paper.js и другие библиотеки для canvas -->
    <script type="text/javascript" src="/calc-assets/js/property.js"></script>
    <script type="text/javascript" src="/calc-assets/js/decimal.js"></script>
    <script type="text/javascript" src="/calc-assets/js/paper-full.js"></script>
    <script type="text/javascript" src="/calc-assets/js/delaunay.js"></script>
    <script type="text/javascript" src="/calc-assets/js/sketch_class.js"></script>
    <!-- Отключаем автоматическую инициализацию sketch.js -->
    <script type="text/javascript">
      // Флаг для отключения автоматической инициализации
      window.SKETCH_AUTO_INIT = false;
      
      // Сохраняем оригинальный jQuery ready
      const originalJQueryReady = jQuery.fn.ready;
      const originalJQueryDocumentReady = jQuery.ready;
      
      // Переопределяем jQuery ready для перехвата вызовов из sketch.js
      jQuery.fn.ready = function(callback) {
        // Если автоинициализация отключена, проверяем callback
        if (window.SKETCH_AUTO_INIT === false && callback) {
          const callbackStr = callback.toString();
          // Проверяем, что это вызов из sketch.js (содержит характерные функции)
          if (callbackStr.includes('paper.setup') || 
              callbackStr.includes('paper.install') ||
              callbackStr.includes('new Sketch()') ||
              callbackStr.includes('activeLayer') ||
              callbackStr.includes('yaBrowser = get_ya_browser') ||
              callbackStr.includes('function clicks()')) {
            console.log('Автоматическая инициализация sketch.js отключена - будет управляться через Vue');
            // Сохраняем callback для последующего вызова
            if (!window.SKETCH_READY_CALLBACK) {
              window.SKETCH_READY_CALLBACK = callback;
            }
            return jQuery(this);
          }
        }
        return originalJQueryReady.call(this, callback);
      };
      
      // Также перехватываем jQuery(document).ready
      jQuery.ready = function(callback) {
        if (window.SKETCH_AUTO_INIT === false && callback) {
          const callbackStr = callback.toString();
          if (callbackStr.includes('paper.setup') || 
              callbackStr.includes('paper.install') ||
              callbackStr.includes('new Sketch()') ||
              callbackStr.includes('activeLayer') ||
              callbackStr.includes('function clicks()')) {
            console.log('Автоматическая инициализация sketch.js отключена');
            if (!window.SKETCH_READY_CALLBACK) {
              window.SKETCH_READY_CALLBACK = callback;
            }
            return;
          }
        }
        return originalJQueryDocumentReady.call(this, callback);
      };
    </script>
    <script type="text/javascript" src="/calc-assets/js/sketch.js"></script>
    <script type="text/javascript">
      // Делаем clicks() доступной глобально после загрузки sketch.js
      // Это нужно, так как clicks() определена внутри jQuery(document).ready()
      if (window.SKETCH_READY_CALLBACK) {
        // После выполнения callback, clicks() будет доступна
        // Но нужно подождать выполнения callback
      }
    </script>
</body>
</html>

