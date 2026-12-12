function downloadSVG() {
    const svg = document.getElementById('container').innerHTML;
    const blob = new Blob([svg.toString()]);
    const element = document.createElement("a");
    element.download = "QrCode.svg";
    element.href = window.URL.createObjectURL(blob);
    element.click();
    element.remove();
  }


function downloadSVGPopp(id) {
  const svg = document.getElementById("container"+id).innerHTML;
  const blob = new Blob([svg.toString()]);
  const element = document.createElement("a");
  element.download = "QrCode.svg";
  element.href = window.URL.createObjectURL(blob);
  element.click();
  element.remove();
}