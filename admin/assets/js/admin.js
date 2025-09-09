$(document).ready(function() {
    // Kullanıcı onaylama
    $('.approve-user').click(function() {
        var userId = $(this).data('user-id');
        var button = $(this);
        
        if (confirm('Bu kullanıcıyı onaylamak istediğinizden emin misiniz?')) {
            button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Onaylanıyor...');
            
            $.ajax({
                url: 'ajax/approve_user.php',
                method: 'POST',
                data: { user_id: userId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Kullanıcı başarıyla onaylandı!');
                        location.reload();
                    } else {
                        alert('Hata: ' + response.message);
                        button.prop('disabled', false).html('<i class="fas fa-check"></i> Onayla');
                    }
                },
                error: function() {
                    alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                    button.prop('disabled', false).html('<i class="fas fa-check"></i> Onayla');
                }
            });
        }
    });
    
    // Kullanıcı reddetme
    $('.reject-user').click(function() {
        var userId = $(this).data('user-id');
        var button = $(this);
        
        if (confirm('Bu kullanıcıyı reddetmek istediğinizden emin misiniz? Bu işlem geri alınamaz.')) {
            button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Reddediliyor...');
            
            $.ajax({
                url: 'ajax/reject_user.php',
                method: 'POST',
                data: { user_id: userId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Kullanıcı reddedildi!');
                        location.reload();
                    } else {
                        alert('Hata: ' + response.message);
                        button.prop('disabled', false).html('<i class="fas fa-times"></i> Reddet');
                    }
                },
                error: function() {
                    alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                    button.prop('disabled', false).html('<i class="fas fa-times"></i> Reddet');
                }
            });
        }
    });
    
    // Rol değiştirme
    $('.change-role').click(function() {
        var userId = $(this).data('user-id');
        var currentRole = $(this).data('current-role');
        var newRole = prompt('Yeni rol (user/moderator/admin):', currentRole);
        
        if (newRole && newRole !== currentRole && ['user', 'moderator', 'admin'].includes(newRole)) {
            $.ajax({
                url: 'ajax/change_role.php',
                method: 'POST',
                data: { 
                    user_id: userId,
                    role: newRole
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Kullanıcı rolü güncellendi!');
                        location.reload();
                    } else {
                        alert('Hata: ' + response.message);
                    }
                },
                error: function() {
                    alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                }
            });
        }
    });
    
    // Kategori silme
    $('.delete-category').click(function() {
        var categoryId = $(this).data('category-id');
        var categoryName = $(this).data('category-name');
        
        if (confirm('"' + categoryName + '" kategorisini silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.')) {
            $.ajax({
                url: 'ajax/delete_category.php',
                method: 'POST',
                data: { category_id: categoryId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Kategori silindi!');
                        location.reload();
                    } else {
                        alert('Hata: ' + response.message);
                    }
                },
                error: function() {
                    alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                }
            });
        }
    });
    
    // Site ayarları kaydetme
    $('#settingsForm').submit(function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        $.ajax({
            url: 'ajax/save_settings.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('Ayarlar başarıyla kaydedildi!');
                } else {
                    alert('Hata: ' + response.message);
                }
            },
            error: function() {
                alert('Bir hata oluştu. Lütfen tekrar deneyin.');
            }
        });
    });
    
    // Entry silme
    $('.delete-entry').click(function() {
        var entryId = $(this).data('entry-id');
        
        if (confirm('Bu entry\'yi silmek istediğinizden emin misiniz?')) {
            $.ajax({
                url: 'ajax/delete_entry.php',
                method: 'POST',
                data: { entry_id: entryId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Entry silindi!');
                        location.reload();
                    } else {
                        alert('Hata: ' + response.message);
                    }
                },
                error: function() {
                    alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                }
            });
        }
    });
    
    // Entry düzenleme
    $('.edit-entry').click(function() {
        var entryId = $(this).data('entry-id');
        var currentContent = $(this).data('current-content');
        var newContent = prompt('Entry içeriğini düzenleyin:', currentContent);
        
        if (newContent && newContent !== currentContent) {
            $.ajax({
                url: 'ajax/edit_entry.php',
                method: 'POST',
                data: { 
                    entry_id: entryId,
                    content: newContent
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('Entry güncellendi!');
                        location.reload();
                    } else {
                        alert('Hata: ' + response.message);
                    }
                },
                error: function() {
                    alert('Bir hata oluştu. Lütfen tekrar deneyin.');
                }
            });
        }
    });
    
    // Mobil menü toggle
    $('.mobile-menu-toggle').click(function() {
        $('.admin-sidebar').toggleClass('open');
    });
    
    // Sayfa yüklendiğinde loading göstergesi
    $(document).ajaxStart(function() {
        $('body').addClass('loading');
    }).ajaxStop(function() {
        $('body').removeClass('loading');
    });
    
    // Auto-refresh pending users count
    setInterval(function() {
        $.ajax({
            url: 'ajax/get_pending_count.php',
            method: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('.badge').text(response.count);
                    if (response.count == 0) {
                        $('.badge').hide();
                    } else {
                        $('.badge').show();
                    }
                }
            }
        });
    }, 30000); // 30 saniyede bir güncelle
});