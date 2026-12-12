function domReady(fn) {
  if (
    document.readyState === "complete" ||
    document.readyState === "interactive"
  ) {
    setTimeout(fn, 1000);
  } else {
    document.addEventListener("DOMContentLoaded", fn);
  }
}

domReady(function () {
  function onScanSuccess(decodeText, decodeResult) {
    var url = decodeText;
    var parts = url.split("/");
    var id = parts[parts.length - 1];
    if (id.length > 0) {
      changeOptions(
        "#Form-relationInputDetailsManageForm-field-InputDetail-card_product_id",
        id
      );
    }
  }


  let htmlscanner = new Html5QrcodeScanner("my-qr-reader", {
    fps: 10,
    qrbos: 250,
  });
  htmlscanner.render(onScanSuccess);
});

function changeOptions(select, option) {
  var $select = $(select);
  $select.find(`option[value='${option}']`).prop("selected", true);
  $select.trigger("change");
}
