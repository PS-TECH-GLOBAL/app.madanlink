$(function () {
  $('#sortable').sortable({
    animation: 150,
    update: function (event, ui) {
      var itemOrderArr = $(this).sortable('toArray'),
        itemIdArr = [],
        thisVal = $(this).data('this-val');

      $(this).find('.ui-sortable-handle').each(function (index) {
        var itemId = $(this).attr('data-item-id');
        itemIdArr.push(itemId);
      });
      //console.log(itemOrderArr);
      $.ajax({
        type: 'post',
        url: 'src/plugins/jquery-ui-sortable/ps-sortable.php',
        data: { item_order: itemOrderArr, item_ids: itemIdArr, this_val: thisVal },
        success: function (data) {
          console.log(data);
          Materialize.toast("Order changed.", 3000);

        },
        error: function (data) {
          console.log(data);
          Materialize.toast("Something went wrong, Please try again.", 3000);
        }
      });
    }
  });
});