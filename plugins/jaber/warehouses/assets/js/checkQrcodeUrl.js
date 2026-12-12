$(document).ready(function () {
    var hashValue = window.location.hash.substring(1);
    if (hashValue) {
        var tr = $("tr");
        tr.each(function (index) {
            var element = this;
            $(this)
                .find("td")
                .each(function () {
                    var tdText = $(this).text().trim();
                    if (tdText == hashValue) {
                        $(element).addClass("circle");
                        $(element).addClass("a-pulse");
                        $(element).attr('data-animation', 'alternate');    
                    }
                });
        });
    }
});

