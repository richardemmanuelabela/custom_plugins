jQuery(function ($) {
  const table = $('#the-list');
  if (!table.length) return;

  table.sortable({
    items: 'tr:not(.no-items)',
    axis: 'y',
    handle: 'td.column-primary',
    placeholder: 'ui-state-highlight',
    forcePlaceholderSize: true,
    cancel: 'a, input, button',
    update: function () {
      const order = [];
      table.find('tr').each(function () {
        const id = $(this).attr('id');
        if (id) order.push(id.replace('post-', ''));
      });
      $.post(ecc_ajax.ajax_url, { action: 'ecc_save_order', order: order });
    },
  });
});
