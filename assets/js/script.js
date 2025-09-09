$(document).ready(function() {
    // Yeni konu modal işlemleri
    $('#newTopicBtn').click(function() {
        $('#newTopicModal').show();
    });
    
    $('.close, #cancelTopic').click(function() {
        $('#newTopicModal').hide();
    });
    
    $(window).click(function(event) {
        if (event.target.id === 'newTopicModal') {
            $('#newTopicModal').hide();
        }
        if (event.target.id === 'editEntryModal') {
            $('#editEntryModal').hide();
        }
    });
    
    // Yeni konu formu
    $('#newTopicForm').submit(function(e) {
        e.preventDefault();
        
        var title = $('#topicTitle').val();
        var categoryId = $('#topicCategory').val();
        var content = $('#topicContent').val();
        
        if (!title || !categoryId || !content) {
            alert('Lütfen tüm alanları doldurun.');
            return;
        }
        
        if (content.length < 10) {
            alert('İlk entry en az 10 karakter olmalıdır.');
            return;
        }
        
        $.ajax({
            url: 'ajax/create_topic.php',
            method: 'POST',
            data: {
                title: title,
                category_id: categoryId,
                content: content
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    if (response.redirect) {
                        window.location.href = response.redirect;
                    } else {
                        location.reload();
                    }
                } else {
                    // Duplicate konu kontrolü
                    if (response.duplicate && response.existing_topic) {
                        showDuplicateTopicDialog(response.existing_topic, content);
                    } else {
                        alert('Hata: ' + response.message);
                    }
                }
            },
            error: function() {
                alert('Bir hata oluştu. Lütfen tekrar deneyin.');
            }
        });
    });
    
    // Yeni entry formu
    $('#entryForm').submit(function(e) {
        e.preventDefault();
        
        var topicId = $('#topicId').val();
        var content = $('#entryContent').val();
        
        if (!content.trim()) {
            alert('Lütfen entry içeriğini yazın.');
            return;
        }
        
        $.ajax({
            url: 'ajax/create_entry.php',
            method: 'POST',
            data: {
                topic_id: topicId,
                content: content
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Hata: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr.responseText);
                alert('Bir hata oluştu. Lütfen tekrar deneyin. Hata: ' + error);
            }
        });
    });
    
    // Arama formu
    $('#searchForm').submit(function(e) {
        var query = $('#searchInput').val().trim();
        if (!query) {
            e.preventDefault();
            alert('Lütfen arama terimi girin.');
        }
    });
    
    // Arama kutusu otomatik tamamlama
    $('#searchInput').on('input', function() {
        var query = $(this).val();
        if (query.length >= 2) {
            $.ajax({
                url: 'ajax/search_suggestions.php',
                method: 'GET',
                data: { q: query },
                dataType: 'json',
                success: function(response) {
                    // Arama önerilerini göster (basit implementasyon)
                    // Daha gelişmiş bir autocomplete için select2 veya benzeri kullanılabilir
                }
            });
        }
    });
    
    // Entry düzenleme
    $('.entry').on('click', '.btn-edit-entry', function(e) {
        e.preventDefault();
        var entryId = $(this).data('entry-id');
        var entryContent = $('#entry-content-' + entryId).text().trim();
        
        // Modal'ı aç ve içeriği doldur
        $('#editEntryId').val(entryId);
        $('#editEntryContent').val(entryContent);
        $('#editEntryModal').show();
    });
    
    // Entry düzenleme modal'ını kapat
    $('#editEntryModal .close, #cancelEditEntry').click(function() {
        $('#editEntryModal').hide();
    });
    
    // Entry düzenleme formu
    $('#editEntryForm').submit(function(e) {
        e.preventDefault();
        
        var entryId = $('#editEntryId').val();
        var content = $('#editEntryContent').val();
        
        if (!content.trim()) {
            alert('Entry içeriği boş olamaz.');
            return;
        }
        
        if (content.length < 10) {
            alert('Entry en az 10 karakter olmalıdır.');
            return;
        }
        
        if (content.length > 5000) {
            alert('Entry en fazla 5000 karakter olabilir.');
            return;
        }
        
        $.ajax({
            url: 'ajax/edit_entry.php',
            method: 'POST',
            data: {
                entry_id: entryId,
                content: content
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    // Entry içeriğini güncelle
                    $('#entry-content-' + entryId).html(response.content);
                    $('#editEntryModal').hide();
                } else {
                    alert('Hata: ' + response.message);
                }
            },
            error: function() {
                alert('Bir hata oluştu. Lütfen tekrar deneyin.');
            }
        });
    });
    
    // Entry silme (gelecekte eklenebilir)
    $('.entry').on('click', '.delete-entry', function(e) {
        e.preventDefault();
        if (confirm('Bu entry\'yi silmek istediğinizden emin misiniz?')) {
            var entryId = $(this).data('entry-id');
            // AJAX ile entry silme işlemi
        }
    });
    
    // Sayfa yüklendiğinde scroll pozisyonunu ayarla
    if (window.location.hash) {
        var target = $(window.location.hash);
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 100
            }, 500);
        }
    }
    
    // Konu listesinde scroll pozisyonunu koru
    $('.topic-item a').click(function() {
        var scrollPos = $('.topic-list').scrollTop();
        sessionStorage.setItem('topicListScroll', scrollPos);
    });
    
    // Sayfa yüklendiğinde scroll pozisyonunu geri yükle
    var savedScroll = sessionStorage.getItem('topicListScroll');
    if (savedScroll) {
        $('.topic-list').scrollTop(savedScroll);
        sessionStorage.removeItem('topicListScroll');
    }
    
    // Klavye kısayolları
    $(document).keydown(function(e) {
        // Ctrl + K ile arama kutusuna odaklan
        if (e.ctrlKey && e.keyCode === 75) {
            e.preventDefault();
            $('#searchInput').focus();
        }
        
        // ESC ile modal kapat
        if (e.keyCode === 27) {
            $('#newTopicModal').hide();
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
                border-color: #e74c3c !important;
                box-shadow: 0 0 5px rgba(231, 76, 60, 0.3) !important;
            }
        `)
        .appendTo('head');
    
    // Loading göstergesi
    function showLoading(element) {
        $(element).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Yükleniyor...');
    }
    
    function hideLoading(element, originalText) {
        $(element).prop('disabled', false).html(originalText);
    }
    
    // AJAX istekleri için loading göstergesi
    $(document).ajaxStart(function() {
        $('body').addClass('loading');
    }).ajaxStop(function() {
        $('body').removeClass('loading');
    });
    
    // Loading CSS
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            body.loading {
                cursor: wait;
            }
            body.loading * {
                pointer-events: none;
            }
        `)
        .appendTo('head');
});

// Duplicate konu dialog fonksiyonu
function showDuplicateTopicDialog(existingTopic, content) {
    var message = 'Bu konu adı zaten mevcut:\n\n';
    message += 'Konu: ' + existingTopic.title + '\n';
    message += 'Kategori: ' + existingTopic.category_name + '\n';
    message += 'Oluşturan: ' + existingTopic.created_by_username + '\n\n';
    message += 'Mevcut konuya entry olarak eklemek ister misiniz?';
    
    if (confirm(message)) {
        // Mevcut konuya entry ekle
        $.ajax({
            url: 'ajax/add_entry_to_existing_topic.php',
            method: 'POST',
            data: {
                topic_id: existingTopic.id,
                topic_slug: existingTopic.slug,
                content: content
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    if (response.redirect) {
                        window.location.href = response.redirect;
                    } else {
                        location.reload();
                    }
                } else {
                    alert('Hata: ' + response.message);
                }
            },
            error: function() {
                alert('Bir hata oluştu. Lütfen tekrar deneyin.');
            }
        });
    }
}