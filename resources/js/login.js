// Interaksi halaman login (JavaScript biasa, tanpa framework).
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('login-form');
  if (!form) return;

  const card = document.getElementById('login-card');
  const email = document.getElementById('email');
  const password = document.getElementById('password');
  const emailError = document.getElementById('email-error');
  const passwordError = document.getElementById('password-error');
  const emailOk = document.getElementById('email-ok');
  const caps = document.getElementById('caps');
  const toggle = document.getElementById('pw-toggle');
  const submit = document.getElementById('submit-btn');
  const greeting = document.getElementById('greeting');

  // Salam akurat mengikuti zona waktu Asia/Jakarta (WIB).
  if (greeting) {
    let jam = new Date().getHours();
    try {
      const jamWib = Number(
        new Intl.DateTimeFormat('en-US', {
          timeZone: 'Asia/Jakarta',
          hour: '2-digit',
          hour12: false,
        }).format(new Date()),
      );
      if (!Number.isNaN(jamWib)) {
        jam = jamWib % 24;
      }
    } catch {
      // Gunakan jam lokal perangkat bila Intl timeZone tidak tersedia.
    }
    greeting.textContent = jam < 11 ? 'Selamat pagi' : jam < 15 ? 'Selamat siang' : jam < 18 ? 'Selamat sore' : 'Selamat malam';
  }

  const polaEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  const pesanEmail = () => {
    const nilai = email.value.trim();
    if (!nilai) {
      return 'Alamat email wajib diisi.';
    }
    if (!polaEmail.test(nilai)) {
      return 'Format alamat email belum tepat. Contoh: nama@klinik.test';
    }
    return '';
  };

  const pesanSandi = () => (password.value ? '' : 'Kata sandi wajib diisi.');

  const perbaruiTanda = () => {
    const valid = email.value.trim() !== '' && pesanEmail() === '';
    emailOk?.classList.toggle('hidden', !valid);
  };

  const aturPesan = (input, node, pesan) => {
    if (!input || !node) return;
    if (pesan) {
      node.textContent = pesan;
      node.hidden = false;
      input.setAttribute('aria-invalid', 'true');
    } else {
      node.textContent = '';
      node.hidden = true;
      input.removeAttribute('aria-invalid');
    }
  };

  let emailDisentuh = false;
  let sandiDisentuh = false;

  const periksaEmail = (tampilkanPesan) => {
    const pesan = pesanEmail();
    if (tampilkanPesan) {
      aturPesan(email, emailError, pesan);
    } else if (pesan === '') {
      aturPesan(email, emailError, '');
    }
    perbaruiTanda();
    return pesan === '';
  };

  const periksaSandi = (tampilkanPesan) => {
    const pesan = pesanSandi();
    if (tampilkanPesan) {
      aturPesan(password, passwordError, pesan);
    } else if (pesan === '') {
      aturPesan(password, passwordError, '');
    }
    return pesan === '';
  };

  email?.addEventListener('input', () => {
    perbaruiTanda();
    if (emailDisentuh && pesanEmail() === '') {
      aturPesan(email, emailError, '');
    }
  });

  email?.addEventListener('blur', () => {
    emailDisentuh = true;
    periksaEmail(true);
  });

  password?.addEventListener('input', () => {
    if (sandiDisentuh && pesanSandi() === '') {
      aturPesan(password, passwordError, '');
    }
  });

  password?.addEventListener('blur', () => {
    sandiDisentuh = true;
    periksaSandi(true);
    if (caps) caps.hidden = true;
  });

  // Tampilkan/sembunyikan kata sandi.
  toggle?.addEventListener('click', () => {
    const tampilkan = password.type === 'password';
    password.type = tampilkan ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(tampilkan));
    toggle.setAttribute('aria-label', tampilkan ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    document.getElementById('eye-open')?.classList.toggle('hidden', tampilkan);
    document.getElementById('eye-closed')?.classList.toggle('hidden', !tampilkan);
    password.focus({ preventScroll: true });
    const akhir = password.value.length;
    try {
      password.setSelectionRange(akhir, akhir);
    } catch {
      // Tipe input tertentu tidak mendukung seleksi; abaikan.
    }
  });

  // Peringatan Caps Lock.
  const periksaCaps = (event) => {
    if (!caps || typeof event.getModifierState !== 'function') return;
    caps.hidden = !event.getModifierState('CapsLock');
  };

  password?.addEventListener('keydown', periksaCaps);
  password?.addEventListener('keyup', periksaCaps);

  const goyang = () => {
    if (!card) return;
    card.classList.remove('animate-shake');
    void card.offsetWidth;
    card.classList.add('animate-shake');
  };

  form.addEventListener('submit', (event) => {
    if (form.dataset.submitting === '1') {
      event.preventDefault();
      return;
    }

    email.value = email.value.trim();
    const emailSah = periksaEmail(true);
    const sandiSah = periksaSandi(true);
    emailDisentuh = true;
    sandiDisentuh = true;

    if (!emailSah || !sandiSah) {
      event.preventDefault();
      goyang();
      (emailSah ? password : email).focus();
      return;
    }

    form.dataset.submitting = '1';
    if (submit) {
      submit.dataset.loading = '1';
      submit.setAttribute('aria-busy', 'true');
    }
  });

  // Pulihkan tombol bila pengguna kembali via BFCache browser.
  window.addEventListener('pageshow', () => {
    delete form.dataset.submitting;
    if (submit) {
      submit.dataset.loading = '0';
      submit.removeAttribute('aria-busy');
    }
  });

  // Parallax kedalaman ringan untuk 3 objek 3D matte clay (desktop pointer halus saja).
  const stage = document.querySelector('[data-login-stage]');
  const clayItems = stage ? Array.from(stage.querySelectorAll('[data-parallax-depth]')) : [];
  if (
    stage &&
    clayItems.length > 0 &&
    window.matchMedia('(pointer: fine)').matches &&
    !window.matchMedia('(prefers-reduced-motion: reduce)').matches
  ) {
    let rafId = 0;
    const aturParallax = (nx, ny) => {
      for (const el of clayItems) {
        const d = Number(el.dataset.parallaxDepth) || 1;
        el.style.setProperty('--px', `${(nx * 6 * d).toFixed(2)}px`);
        el.style.setProperty('--py', `${(ny * 6 * d).toFixed(2)}px`);
      }
    };
    stage.addEventListener('pointermove', (e) => {
      if (rafId) return;
      rafId = requestAnimationFrame(() => {
        rafId = 0;
        const r = stage.getBoundingClientRect();
        aturParallax(((e.clientX - r.left) / r.width - 0.5) * 2, ((e.clientY - r.top) / r.height - 0.5) * 2);
      });
    }, { passive: true });
    stage.addEventListener('pointerleave', () => aturParallax(0, 0), { passive: true });
  }

  // Goyangkan kartu dan arahkan fokus bila server mengembalikan error.
  if (card?.dataset.hasError === '1') {
    goyang();
    const bermasalah = form.querySelector('[aria-invalid="true"]');
    if (bermasalah && document.activeElement !== bermasalah) {
      bermasalah.focus({ preventScroll: false });
    }
  }
});
