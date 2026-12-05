(() => {
  const FLAG = 'lanay.staff.fullscreen';
  const root = document.documentElement;
  const supported = !!(root.requestFullscreen || root.webkitRequestFullscreen);

  const isFullscreen = () => !!(document.fullscreenElement || document.webkitFullscreenElement);

  const readFlag = () => {
    try {
      return sessionStorage.getItem(FLAG) === '1';
    } catch (error) {
      return false;
    }
  };

  const writeFlag = (on) => {
    try {
      if (on) sessionStorage.setItem(FLAG, '1');
      else sessionStorage.removeItem(FLAG);
    } catch (error) {
      return;
    }
  };

  const enter = () => {
    if (!supported || isFullscreen()) return;
    try {
      const result = (root.requestFullscreen || root.webkitRequestFullscreen).call(root, { navigationUI: 'hide' });
      if (result && result.catch) result.catch(() => {});
    } catch (error) {
      return;
    }
  };

  let enteredOnThisPage = false;

  const onChange = () => {
    if (isFullscreen()) {
      enteredOnThisPage = true;
    } else if (enteredOnThisPage) {
      writeFlag(false);
    }
  };
  document.addEventListener('fullscreenchange', onChange);
  document.addEventListener('webkitfullscreenchange', onChange);

  document.addEventListener(
    'click',
    (event) => {
      const link = event.target.closest && event.target.closest('a[href*="page=staff"]');
      if (!link) return;
      writeFlag(true);
      enter();
    },
    true
  );

  if (readFlag() && !isFullscreen()) {
    const resume = () => {
      document.removeEventListener('pointerdown', resume, true);
      document.removeEventListener('keydown', resume, true);
      if (readFlag()) enter();
    };
    document.addEventListener('pointerdown', resume, true);
    document.addEventListener('keydown', resume, true);
  }
})();
