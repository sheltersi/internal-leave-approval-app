import './bootstrap';
import Swal from 'sweetalert2';

// Make Swal available globally for Livewire
window.Swal = Swal;

// Styled alert configuration
const styledAlert = (type, title, message) => {
    const config = {
        icon: type,
        title: title,
        text: message,
        confirmButtonColor: '#10b981',
        confirmButtonText: 'OK',
        timer: type === 'success' ? 2000 : null,
        timerProgressBar: type === 'success',
        customClass: {
            popup: 'rounded-2xl shadow-2xl',
            title: 'text-xl font-semibold',
            htmlContainer: 'text-gray-600',
        },
        backdrop: 'bg-black/50',
        allowOutsideClick: false,
    };

    if (type === 'success') {
        return Swal.fire({
            ...config,
            icon: 'success',
            background: '#ffffff',
            color: '#1f2937',
            showClass: {
                popup: 'swal2-show animate__animated animate__fadeInUp animate__faster',
            },
            hideClass: {
                popup: 'animate__animated animate__fadeOutDown animate__faster',
            },
        });
    } else {
        return Swal.fire({
            ...config,
            icon: 'error',
            background: '#ffffff',
            color: '#1f2937',
            confirmButtonColor: '#ef4444',
            showClass: {
                popup: 'swal2-show animate__animated animate__shake animate__faster',
            },
        });
    }
};

// Show alert wrapper
const showAlert = (type, title, message) => {
    console.log('Showing styled alert:', type, title, message);
    styledAlert(type, title, message);
};

// Expose showAlert globally
window.showAlert = showAlert;

// Detect if running in native Android WebView
const isNativeAndroid = () => {
    return typeof window.AndroidBridge !== 'undefined';
};

// Toast configuration (fallback for non-native)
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

// Handle Livewire events
const handleLivewireEvent = (event, callback) => {
    if (window.Livewire) {
        if (typeof Livewire.on === 'function') {
            Livewire.on(event, callback);
        }
    }
    window.addEventListener(event, (e) => callback(e.detail));
};

// Setup event listeners
const setupLivewireListeners = () => {
    console.log('Setting up Livewire listeners');

    handleLivewireEvent('showSuccess', (message) => showAlert('success', 'Success!', message));
    handleLivewireEvent('showError', (message) => showAlert('error', 'Error!', message));

    handleLivewireEvent('refresh-dashboard', () => {
        window.location.reload();
    });

    handleLivewireEvent('showConfirm', (config) => {
        Swal.fire({
            title: config.title || 'Are you sure?',
            text: config.text || '',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: config.confirmText || 'Yes, proceed!',
            cancelButtonText: config.cancelText || 'Cancel',
            customClass: {
                popup: 'rounded-2xl shadow-2xl',
            },
        }).then((result) => {
            if (result.isConfirmed && config.onConfirm) {
                Livewire.dispatch(config.onConfirm);
            }
        });
    });
};

// Initialize
const init = () => {
    if (window.Livewire) {
        setupLivewireListeners();
    } else {
        document.addEventListener('livewire:init', setupLivewireListeners);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
