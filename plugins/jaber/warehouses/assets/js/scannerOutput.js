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
    var hashIndex = decodeText.indexOf("#");
    if (hashIndex !== -1) {
      var input_details_id = decodeText.substring(hashIndex + 1);

      $.request("onGetInputData", {
        data: { input_details_id: input_details_id },
        success:  function (data) {
           changeOptions(
            "#Form-relationOutputDetailsManageForm-field-OutputDetail-zone_id",
            data.zone_id
          );
          setTimeout(function() {
            changeOptions(
                "#Form-relationOutputDetailsManageForm-field-OutputDetail-card_product_id",
                data.card_product_id
            );
        }, 2000); 
        
        },
      });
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