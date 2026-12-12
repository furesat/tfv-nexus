const list = document.querySelector('.kit ul')
if (list) {
  const entries = [...list.querySelectorAll('li')]
  const label = document.createElement('p')
  label.className = 'folio'
  label.setAttribute('role', 'status')
  list.after(label)
  function count() {
    label.textContent = list.querySelectorAll('input:checked').length + ' / ' + entries.length + ' packed'
  }
  for (const row of entries) {
    const key = 'roadbook:' + location.pathname + ':' + row.textContent
    const wrapper = document.createElement('label')
    const box = document.createElement('input')
    box.type = 'checkbox'
    const text = document.createElement('span')
    text.textContent = row.textContent
    try {
      box.checked = localStorage.getItem(key) === 'yes'
    } catch {}
    box.addEventListener('change', () => {
      try {
        localStorage.setItem(key, box.checked ? 'yes' : 'no')
      } catch {}
      count()
    })
    wrapper.append(box, text)
    row.replaceChildren(wrapper)
  }
  count()
}
