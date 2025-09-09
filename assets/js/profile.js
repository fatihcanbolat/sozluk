$(document).ready(function() {
    // Şifre eşleşme kontrolü
    $('#new_password, #confirm_password').on('input', function() {
        var newPassword = $('#new_password').val();
        var confirmPassword = $('#confirm_password').val();
        
        if (confirmPassword && newPassword !== confirmPassword) {
            $('#confirm_password')[0].setCustomValidity('Şifreler eşleşmiyor');
        } else {
            $('#confirm_password')[0].setCustomValidity('');
        }
    });
    
    // Profil resmi önizleme
    $('#profile_image').on('input', function() {
        var url = $(this).val();
        if (url && isValidUrl(url)) {
            $('.profile-avatar img').attr('src', url).show();
            $('.profile-avatar i').hide();
        } else {
            $('.profile-avatar img').hide();
            $('.profile-avatar i').show();
        }
    });
    
    // URL validasyonu
    function isValidUrl(string) {
        try {
            new URL(string);
            return true;
        } catch (_) {
            return false;
        }
    }
    
    // Form gönderimi
    $('.profile-form').submit(function(e) {
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        
        // Loading durumu
        submitBtn.addClass('loading').prop('disabled', true);
        
        // Form verilerini kontrol et
        var action = form.find('input[name="action"]').val();
        
        if (action === 'change_password') {
            var newPassword = $('#new_password').val();
            var confirmPassword = $('#confirm_password').val();
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('Şifreler eşleşmiyor!');
                submitBtn.removeClass('loading').prop('disabled', false);
                return false;
            }
        }
        
        // Form gönderildikten sonra loading'i kaldır
        setTimeout(function() {
            submitBtn.removeClass('loading').prop('disabled', false);
        }, 2000);
    });
    
    // Auto-save bio (draft)
    var bioTimeout;
    $('#bio').on('input', function() {
        clearTimeout(bioTimeout);
        bioTimeout = setTimeout(function() {
            // Bio'yu localStorage'a kaydet
            localStorage.setItem('bio_draft', $('#bio').val());
        }, 1000);
    });
    
    // Sayfa yüklendiğinde draft'i geri yükle
    var bioDraft = localStorage.getItem('bio_draft');
    if (bioDraft && !$('#bio').val()) {
        $('#bio').val(bioDraft);
    }
    
    // Form gönderildiğinde draft'i temizle
    $('.profile-form').submit(function() {
        localStorage.removeItem('bio_draft');
    });
    
    // Karakter sayacı
    $('#bio').on('input', function() {
        var length = $(this).val().length;
        var maxLength = 500;
        
        if (!$(this).next('.char-counter').length) {
            $(this).after('<div class="char-counter"></div>');
        }
        
        var counter = $(this).next('.char-counter');
        counter.text(length + '/' + maxLength);
        
        if (length > maxLength) {
            counter.css('color', '#dc3545');
        } else if (length > maxLength * 0.8) {
            counter.css('color', '#ffc107');
        } else {
            counter.css('color', '#6c757d');
        }
    });
    
    // İlk yüklemede karakter sayacını göster
    $('#bio').trigger('input');
    
    // Profil resmi yükleme
    $('#profile_image').on('blur', function() {
        var url = $(this).val();
        if (url && isValidUrl(url)) {
            // Resmin yüklenip yüklenmediğini kontrol et
            var img = new Image();
            img.onload = function() {
                $('.profile-avatar img').attr('src', url).show();
                $('.profile-avatar i').hide();
            };
            img.onerror = function() {
                alert('Geçersiz resim URL\'si');
                $(this).val('');
                $('.profile-avatar img').hide();
                $('.profile-avatar i').show();
            };
            img.src = url;
        }
    });
    
    // Klavye kısayolları
    $(document).keydown(function(e) {
        // Ctrl + S ile profil kaydet
        if (e.ctrlKey && e.keyCode === 83) {
            e.preventDefault();
            $('.profile-form').first().submit();
        }
    });
    
    // Smooth scroll
    $('a[href^="#"]').click(function(e) {
        e.preventDefault();
        var target = $($(this).attr('href'));
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 100
            }, 500);
        }
    });
    
    // Form validasyonu
    $('input[required], textarea[required]').on('blur', function() {
        if (!$(this).val().trim()) {
            $(this).addClass('error');
        } else {
            $(this).removeClass('error');
        }
    });
    
    // Hata stilleri için CSS
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .error {
                border-color: #dc3545 !important;
                box-shadow: 0 0 0 2px rgba(220, 53, 69, 0.2) !important;
            }
            .char-counter {
                font-size: 0.8rem;
                color: #6c757d;
                text-align: right;
                margin-top: 0.25rem;
            }
        `)
        .appendTo('head');
});