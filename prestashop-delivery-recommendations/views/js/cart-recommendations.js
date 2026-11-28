document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.slick !== 'function') {
        return;
    }

    const $ = window.jQuery;
    const $slider = $('.js-dr-slider');

    if (!$slider.length) {
        return;
    }

    $slider.slick({
        infinite: true,
        slidesToShow: 4,
        slidesToScroll: 4,
        autoplay: true,
        autoplaySpeed: 3000,
        arrows: true,
        dots: true,
        prevArrow: $('.js-dr-prev'),
        nextArrow: $('.js-dr-next'),
        responsive: [
            {
                breakpoint: 1200,
                settings: {
                    infinite: false,
                    slidesToShow: 3,
                    slidesToScroll: 3,
                    autoplay: false,
                },
            },
            {
                breakpoint: 992,
                settings: {
                    infinite: false,
                    slidesToShow: 3,
                    slidesToScroll: 3,
                    autoplay: true,
                },
            },
            {
                breakpoint: 576,
                settings: {
                    infinite: true,
                    slidesToShow: 2,
                    slidesToScroll: 2,
                    dots: false,
                },
            },
        ],
    });

    $('.js-dr-prev, .js-dr-next').on('click', function () {
        this.blur();
    });
});