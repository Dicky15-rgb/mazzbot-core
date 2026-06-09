<script>
    var activeRoom = "";

    function tutupChatMobile() {
        $('.main-chat').removeClass('mobile-active');
        activeRoom = "";
        $('.contact-item').removeClass('active');
        
        setTimeout(() => {
            $('#header-target, #footer-chat, #preview-container').hide();
            $('#area-chat').html('');
        }, 300);
    }

    function renderGambar(text) {
        if (!text) return "";
        return text.replace(/\[IMG\](.*?)\[\/IMG\]/g, '<img src="../$1" onclick="bukaPopupGambar(\'../$1\')" class="img-premium-bubble" alt="Media">');
    }

    function bukaPopupGambar(src) {
        $('#img-modal-content').attr('src', src);
        $('#img-modal').addClass('show');
    }
    
    function tutupPopupGambar() {
        $('#img-modal').removeClass('show');
        setTimeout(() => { $('#img-modal-content').attr('src', ''); }, 300);
    }

    $(document).ready(function() {
        $('.contact-item').each(function() {
            var nomer = $(this).attr('id').replace('kontak-', '');
            var savedName = localStorage.getItem('wa_name_' + nomer);
            if(savedName && savedName !== nomer) { $(this).find('.nama-pengirim-sidebar').text(savedName); }
            
            var savedPP = localStorage.getItem('wa_pp_' + nomer);
            if(savedPP) { $(this).find('.avatar').html(`<img src="${savedPP}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">`); }
        });
    });
    
    function filterKontak() {
        var value = $('#cari-kontak').val().toLowerCase();
        $('.contact-item').filter(function() { $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1) });
    }
    
    function tutupSemuaChat() {
        if(window.innerWidth <= 768) {
            tutupChatMobile();
            return;
        }
        activeRoom = "";
        $('.contact-item').removeClass('active');
        $('#header-target, #footer-chat, #preview-container').hide();
        location.reload(); 
    }

    function formatLastSeen(datetimeStr) {
        if(!datetimeStr) return "";
        var date = new Date(datetimeStr);
        var today = new Date();
        var isToday = (date.getDate() == today.getDate() && date.getMonth() == today.getMonth() && date.getFullYear() == today.getFullYear());
        var hours = date.getHours().toString().padStart(2, '0');
        var minutes = date.getMinutes().toString().padStart(2, '0');
        if(isToday) return "Hari ini pukul " + hours + ":" + minutes;
        return date.getDate() + "/" + (date.getMonth()+1) + "/" + date.getFullYear() + " " + hours + ":" + minutes;
    }

    function bukaChat(nomor) {
        activeRoom = nomor;

        if(window.innerWidth <= 768) { $('.main-chat').addClass('mobile-active'); }

        $('#unread-' + nomor).hide().text('0');
        $('.contact-item').removeClass('active');
        $('#kontak-' + nomor).addClass('active');
        
        var savedName = localStorage.getItem('wa_name_' + nomor);
        var namaSidebar = $('#nama-sidebar-' + nomor).text();
        var namaFinal = (savedName && savedName !== nomor) ? savedName : namaSidebar;
        
        $('#header-target, #footer-chat').show();
        $('#nama-target').text(namaFinal); 
        
        var savedPP = localStorage.getItem('wa_pp_' + nomor);
        if(savedPP) { 
            $('.chat-header .avatar').html(`<img src="${savedPP}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">`); 
        } else {
            $('.chat-header .avatar').html('<i class="fa-solid fa-user" style="color: #475569; font-size: 1.3rem;"></i>'); 
        }
        
        var lastSeenRaw = $('#kontak-' + nomor).attr('data-last-seen');
        if (lastSeenRaw === 'Online') {
            $('#subnama-target').html('<div class="status-dot"></div> <span style="color:#10b981; font-weight:600;">Sedang Online</span>');
        } else if (lastSeenRaw && lastSeenRaw !== '') {
            $('#subnama-target').html('<i class="fa-regular fa-clock me-1"></i> Terakhir dilihat: ' + formatLastSeen(lastSeenRaw));
        } else {
            $('#subnama-target').html('<i class="fa-solid fa-mobile-screen me-1"></i> +' + nomor);
        }

        $('#input-tujuan').val(nomor);
        $('#area-chat').html('<div style="text-align:center; color:#94a3b8; margin-top:100px; display:flex; flex-direction:column; align-items:center; justify-content:center;"><div class="spinner-grow text-danger mb-3" role="status" style="width:3rem; height:3rem; animation-duration:1.5s;"></div><br><span style="font-weight:700; color:#fff;">Menarik riwayat enkripsi...</span></div>');
        
        $.post('get_chat.php', { nomor: nomor }, function(data) {
            if(data.trim() == '') {
                $('#area-chat').html('<div style="text-align:center; color:#94a3b8; margin-top:80px; font-style:italic;"><i class="fa-solid fa-ghost fa-3x mb-3 opacity-30"></i><br>Belum ada riwayat obrolan dengan Klien ini.</div>');
            } else {
                let dataDisulap = renderGambar(data);
                $('#area-chat').html(dataDisulap);
                setTimeout(scrollToBottom, 150);
            }
        });
    }

    function hapusObrolanAktif() {
        if(!activeRoom) return;
        if(confirm("Yakin ingin menghapus seluruh riwayat pesan dengan +" + activeRoom + " ini?")) {
            $.post('hapus_chat.php', { nomor: activeRoom }, function(res) {
                if(res.trim() == 'ok') {
                    $('#kontak-' + activeRoom).fadeOut(400, function() { 
                        $(this).remove(); 
                        if($('.contact-item').length == 0) { location.reload(); }
                    });
                    tutupSemuaChat();
                } else {
                    alert("Gagal menghapus obrolan.");
                }
            });
        }
    }

    function hapusSatuChat(nomor) {
        if(confirm("SULTAN! Yakin ingin menghapus obrolan beserta seluruh riwayat dengan +" + nomor + " ini secara instan?")) {
            $.post('hapus_chat.php', { nomor: nomor }, function(res) {
                if(res.trim() == 'ok') {
                    $('#kontak-' + nomor).css({'transform': 'translateX(-50px) scale(0.8)', 'opacity': '0'});
                    setTimeout(function() { 
                        $('#kontak-' + nomor).remove(); 
                        if(activeRoom === nomor) { tutupSemuaChat(); }
                        if($('.contact-item').length == 0) { location.reload(); }
                    }, 400);
                } else {
                    alert("Gagal menghapus obrolan.");
                }
            });
        }
    }

    function scrollToBottom() {
        var chatBody = document.getElementById('area-chat');
        chatBody.scrollTo({ top: chatBody.scrollHeight, behavior: 'smooth' });
    }

    function tampilkanPreview(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('#preview-img').attr('src', e.target.result);
                $('#preview-container').fadeIn(300);
                $('#input-pesan').focus();
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function hapusGambar() {
        $('#input-gambar').val('');
        $('#preview-container').fadeOut(300);
    }

    var pusher = new Pusher('3cf39538c2613318284b', { cluster: 'ap1' });
    var channel = pusher.subscribe('live-chat-user-<?php echo $id_login; ?>');
    
    channel.bind('pesan-baru', function(data) {
        let namaAsliPengirim = data.nama ? data.nama : data.pengirim;
        let pesanDisulap = renderGambar(data.pesan);

        if (data.tipe === 'masuk') {
            document.getElementById('ting-sound').play().catch(function(e){});
            localStorage.setItem('wa_name_' + data.pengirim, namaAsliPengirim);
            
            if (data.pp_url && data.pp_url !== '') {
                localStorage.setItem('wa_pp_' + data.pengirim, data.pp_url);
                $('#kontak-' + data.pengirim).find('.avatar').html(`<img src="${data.pp_url}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">`);
                if (activeRoom === data.pengirim) {
                    $('.chat-header .avatar').html(`<img src="${data.pp_url}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">`);
                }
            }

            var kontakDiv = $('#kontak-' + data.pengirim);
            if(kontakDiv.length) { kontakDiv.attr('data-last-seen', 'Online'); }
        }

        if(data.pengirim === activeRoom || data.tujuan === activeRoom) {
            var htmlBubble = '';
            // PERBAIKAN STRUKTUR HTML PUSHER
            if(data.tipe === 'masuk') {
                htmlBubble = `
                    <div class="chat-message masuk slide-in-left">
                        <div class="bubble">
                            <span class="pengirim-nama">${namaAsliPengirim}</span>
                            ${pesanDisulap}
                            <div class="waktu">${data.waktu}</div>
                        </div>
                    </div>`;
                $('#nama-target').text(namaAsliPengirim);
                $('#subnama-target').html('<div class="status-dot"></div> <span style="color:#10b981; font-weight:600;">Sedang Online</span>');
            } else {
                htmlBubble = `
                    <div class="chat-message keluar slide-in-right">
                        <div class="bubble">
                            ${pesanDisulap}
                            <div class="waktu">${data.waktu} <i class="fa-solid fa-check-double ms-1"></i></div>
                        </div>
                    </div>`;
            }
            
            $('.welcome-screen').remove();
            $('#area-chat').append(htmlBubble);
            setTimeout(scrollToBottom, 100);
        } 
        else if (data.tipe === 'masuk') {
            let badge = $('#unread-' + data.pengirim);
            if(badge.length) {
                let currentCount = parseInt(badge.text()) || 0;
                badge.text(currentCount + 1).show();
            }
        }
        
        if(data.tipe === 'masuk') {
            if($('#kontak-' + data.pengirim).length == 0) {
                var unreadDisplay = (data.pengirim !== activeRoom) ? 'flex' : 'none';
                var unreadCount = (data.pengirim !== activeRoom) ? '1' : '0';
                var userAvatar = (data.pp_url && data.pp_url !== '') ? `<img src="${data.pp_url}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">` : `<i class="fa-solid fa-user"></i>`;
                let plt = data.platform ? data.platform.toLowerCase() : 'wa';
                let iconPlt = (plt === 'tg' || plt === 'telegram') ? '<i class="fa-brands fa-telegram" style="color: #00f2fe;" title="Telegram"></i>' : '<i class="fa-brands fa-whatsapp" style="color: #10b981;" title="WhatsApp"></i>';

                var newContact = `
                <div class="contact-item" onclick="bukaChat('${data.pengirim}')" id="kontak-${data.pengirim}" data-last-seen="Online">
                    <div class="avatar">${userAvatar}</div>
                    <div class="contact-info">
                        <div class="contact-text">
                            <h4>${iconPlt} <span class="nama-pengirim-sidebar text-truncate" id="nama-sidebar-${data.pengirim}">Klien</span></h4>
                            <div class="nomor-sub">+${data.pengirim}</div>
                            <div style="font-size: 0.65rem; color: #64748b; margin-top: 5px; display: flex; align-items: center; gap: 5px; font-weight: 600;"><i class="fa-solid fa-robot" style="color: #e11d48;"></i> Via: +${data.tujuan}</div>
                        </div>
                        <span class="unread-badge" id="unread-${data.pengirim}" style="display: ${unreadDisplay};">${unreadCount}</span>
                    </div>
                    <button class="btn-delete-contact fa-solid fa-xmark" onclick="event.stopPropagation(); hapusSatuChat('${data.pengirim}')" title="Hapus Obrolan" style="position: absolute; right: 10px; top: 10px; background: transparent; border: none; color: #64748b; cursor: pointer; transition: 0.3s;"></button>
                </div>`;
                $('#daftar-kontak').prepend(newContact);
            } else {
                $('#nama-sidebar-' + data.pengirim).text(namaAsliPengirim);
                var contactDiv = $('#kontak-' + data.pengirim).detach();
                $('#daftar-kontak').prepend(contactDiv);
                contactDiv.css({'background': 'rgba(225,29,72,0.1)'});
                setTimeout(function(){ contactDiv.css({'background': 'transparent'}); }, 1000);
            }
        }
    });

    function kirimPesan() {
        var tujuan = $('#input-tujuan').val();
        var isiPesan = $('#input-pesan').val();
        var fileGambar = $('#input-gambar')[0].files[0];
        
        if((isiPesan.trim() !== "" || fileGambar) && tujuan !== "") {
            var formData = new FormData();
            formData.append('tujuan', tujuan);
            formData.append('pesan', isiPesan);
            if(fileGambar) { formData.append('gambar', fileGambar); }

            $('#btn-send').html('<i class="fa-solid fa-circle-notch fa-spin"></i>');

            $.ajax({
                url: '../kirim.php', type: 'POST', data: formData, processData: false, contentType: false,
                success: function(response) {
                    if(response.includes("Gagal")) { alert(response); }
                    $('#input-pesan').val(''); 
                    hapusGambar();
                    $('#btn-send').html('<i class="fa-solid fa-paper-plane"></i>');
                    $('#input-pesan').focus(); 
                },
                error: function() {
                    alert("Gagal mengirim pesan. Cek koneksi Anda.");
                    $('#btn-send').html('<i class="fa-solid fa-paper-plane"></i>');
                }
            });
        }
    }

    $('#input-pesan').keypress(function(e){ if(e.which == 13) { kirimPesan(); return false; } });
</script>