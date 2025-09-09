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
    
    // Entry düzenleme modal
    $('.edit-entry').click(function() {
        var entryId = $(this).data('entry-id');
        var currentContent = $(this).data('current-content');
        
        $('#editEntryId').val(entryId);
        $('#editEntryContent').val(currentContent);
        
        $('#editEntryModal').show();
    });
    
    $('.close, #cancelEditEntry').click(function() {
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
    
    // Modal kapatma
    $(window).click(function(event) {
        if (event.target.classList.contains('modal')) {
            $('.modal').hide();
        }
    });
    
    // Klavye kısayolları
    $(document).keydown(function(e) {
        // ESC ile modal kapat
        if (e.keyCode === 27) {
            $('.modal').hide();
        }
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