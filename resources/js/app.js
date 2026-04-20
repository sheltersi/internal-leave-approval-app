import './bootstrap';
import Swal from 'sweetalert2';

// Make Swal available globally for Livewire
window.Swal = Swal;

// SweetAlert Toast configuration
window.Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
});

// Listen for Livewire events
document.addEventListener('livewire:initialized', () => {
    Livewire.on('showSuccess', (message) => {
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: message,
            confirmButtonColor: '#10b981',
            timer: 3000,
            timerProgressBar: true,
        });
    });

    Livewire.on('showError', (message) => {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: message,
            confirmButtonColor: '#ef4444',
        });
    });

    Livewire.on('showConfirm', (config) => {
        Swal.fire({
            title: config.title || 'Are you sure?',
            text: config.text || '',
            icon: config.icon || 'warning',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: config.confirmText || 'Yes, proceed!',
            cancelButtonText: config.cancelText || 'Cancel',
        }).then((result) => {
            if (result.isConfirmed && config.onConfirm) {
                Livewire.dispatch(config.onConfirm);
            }
        });
    });
});
