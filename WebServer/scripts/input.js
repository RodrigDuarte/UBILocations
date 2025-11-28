$(document).ready(function() {
    $("input.auto_resize").on("input", function() {
        var value = this.value;
        $("span.auto_resize").text(value);
        var width = $("span.auto_resize").width();

        if (width >= 10 && value.length > 0) {
            this.style.width = (width + 10) + "px";
        } else {
            this.style.width = "10px";
        }

    });
});
