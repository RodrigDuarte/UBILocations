$(document).ready(function() {
    $('.accordion_content').hide();

        $('.accordion_header').click(function() {
            $(this).toggleClass('active');
            $(this).next('.accordion_content').slideToggle(100);
        });
});
