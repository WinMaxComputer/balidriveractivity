(function () {
  window.setupProductPhotoOrder = function (zone, status) {
    let dragged = null;

    function previews() {
      return Array.from(zone.querySelectorAll('.dz-preview'));
    }

    function update(message) {
      const items = previews();
      items.forEach(function (item, index) {
        item.querySelector('.product-photo-position').textContent = index === 0 ? 'Cover' : 'Photo ' + (index + 1);
        item.querySelector('[data-photo-move="earlier"]').disabled = index === 0;
        item.querySelector('[data-photo-move="later"]').disabled = index === items.length - 1;
      });
      if (message) status.textContent = message;
    }

    function attach(file) {
      const preview = file.previewElement;
      preview.draggable = true;
      const controls = document.createElement('div');
      controls.className = 'product-photo-controls';
      const label = document.createElement('span');
      label.className = 'product-photo-position';
      controls.appendChild(label);
      [['earlier', '←', 'Move photo earlier'], ['later', '→', 'Move photo later']].forEach(function (option) {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.photoMove = option[0];
        button.setAttribute('aria-label', option[2] + ': ' + file.name);
        button.textContent = option[1];
        controls.appendChild(button);
      });
      preview.appendChild(controls);
      update();
    }

    function setName(file, name) {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'document[]';
      input.value = name;
      file.previewElement.appendChild(input);
    }

    zone.addEventListener('click', function (event) {
      const button = event.target.closest('[data-photo-move]');
      if (!button || !zone.contains(button)) return;
      event.preventDefault();
      event.stopPropagation();
      const item = button.closest('.dz-preview');
      const items = previews();
      const index = items.indexOf(item);
      const target = button.dataset.photoMove === 'earlier' ? items[index - 1] : items[index + 1];
      if (!target) return;
      if (button.dataset.photoMove === 'earlier') {
        zone.insertBefore(item, target);
      } else {
        zone.insertBefore(item, target.nextSibling);
      }
      update('Photo moved to position ' + (previews().indexOf(item) + 1) + '.');
      const focusTarget = button.disabled
        ? item.querySelector('[data-photo-move="' + (button.dataset.photoMove === 'earlier' ? 'later' : 'earlier') + '"]')
        : button;
      focusTarget.focus();
    });

    zone.addEventListener('dragstart', function (event) {
      const item = event.target.closest('.dz-preview');
      if (!item || event.target.closest('button, a')) {
        event.preventDefault();
        return;
      }
      dragged = item;
      item.classList.add('product-photo-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', 'product-photo');
    });

    zone.addEventListener('dragover', function (event) {
      if (!dragged) return;
      event.preventDefault();
      event.stopPropagation();
      const target = event.target.closest('.dz-preview');
      if (!target || target === dragged || !zone.contains(target)) return;
      const rect = target.getBoundingClientRect();
      zone.insertBefore(dragged, event.clientX < rect.left + rect.width / 2 ? target : target.nextSibling);
      update();
    }, true);

    zone.addEventListener('drop', function (event) {
      if (!dragged) return;
      event.preventDefault();
      event.stopPropagation();
      update('Photo moved to position ' + (previews().indexOf(dragged) + 1) + '.');
    }, true);

    zone.addEventListener('dragend', function () {
      if (dragged) dragged.classList.remove('product-photo-dragging');
      dragged = null;
    });

    return { attach: attach, setName: setName, update: update };
  };
})();
