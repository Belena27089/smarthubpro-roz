document.addEventListener('DOMContentLoaded', function () {
  // Инициализируем все pop-over одной командой
  const $btns = $('[data-toggle="popover"]');

  if ($btns.length) {
    $btns.popover({
      container: 'body', // чтобы всплывал поверх всего
      sanitize: false    // нам нужны <ul><li>, не режем HTML
    });
  }
});
