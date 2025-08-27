    const form = document.getElementById('lead-form');
    const boxErr = document.getElementById('form-errors');
    const boxOk  = document.getElementById('form-success');

    function showErrors(msg, fieldErrors = {}) {
      boxOk.hidden = true;
      boxErr.hidden = false;

      // Собираем общий текст + по полям
      let html = '';
      if (msg) html += `<p>${msg}</p>`;
      const list = Object.entries(fieldErrors)
        .map(([k,v]) => `<li><strong>${k}:</strong> ${v}</li>`)
        .join('');
      if (list) html += `<ul>${list}</ul>`;
      boxErr.innerHTML = html;
    }

    function showSuccess(msg) {
      boxErr.hidden = true;
      boxOk.hidden = false;
      boxOk.textContent = msg;
      // Скрываем форму
      form.hidden = true;
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const fd = new FormData(form);
      const payload = Object.fromEntries(fd.entries());

      try {
        const res = await fetch('../api/submit.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });

        const data = await res.json();

        if (!res.ok || !data.ok) {
          showErrors(data.message || 'Ошибка отправки.', data.errors || {});
          return;
        }

        showSuccess(data.message || 'Заявка отправлена.');
      } catch (err) {
        showErrors('Сервер недоступен. Попробуйте позже.');
      }
    });