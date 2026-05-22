import { reactive } from 'vue';

type AlertType = 'success' | 'error' | 'warning' | 'info' | 'confirm';

export interface AlertOptions {
  type: AlertType;
  title: string;
  message: string;
  confirmText?: string;
  cancelText?: string;
  persistent?: boolean;
}

interface AlertState extends AlertOptions {
  show: boolean;
  resolvePromise: ((value: boolean) => void) | null;
}

const state = reactive<AlertState>({
  show: false,
  type: 'info',
  title: '',
  message: '',
  confirmText: 'Tutup',
  cancelText: 'Batalkan',
  persistent: false,
  resolvePromise: null
});

export function useAlert() {
  const showConfirm = (options: Omit<AlertOptions, 'type'> & { type?: AlertType }): Promise<boolean> => {
    return new Promise((resolve) => {
      state.title = options.title;
      state.message = options.message;
      state.type = options.type || 'confirm';
      state.confirmText = options.confirmText || 'Ya';
      state.cancelText = options.cancelText || 'Batalkan';
      state.persistent = options.persistent ?? true;
      state.resolvePromise = resolve;
      state.show = true;
    });
  };

  const showAlert = (title: string, message: string, type: AlertType) => {
    return new Promise<boolean>((resolve) => {
      state.title = title;
      state.message = message;
      state.type = type;
      state.confirmText = 'Tutup';
      state.persistent = false;
      state.resolvePromise = resolve;
      state.show = true;
    });
  };

  const showSuccess = (title: string, message: string) => showAlert(title, message, 'success');
  const showError = (title: string, message: string) => showAlert(title, message, 'error');
  const showWarning = (title: string, message: string) => showAlert(title, message, 'warning');
  const showInfo = (title: string, message: string) => showAlert(title, message, 'info');

  const confirm = () => {
    if (state.resolvePromise) {
      state.resolvePromise(true);
    }
    close();
  };

  const cancel = () => {
    if (state.resolvePromise) {
      state.resolvePromise(false);
    }
    close();
  };

  const close = () => {
    state.show = false;
    setTimeout(() => {
      state.resolvePromise = null;
    }, 300);
  };

  return {
    state,
    showConfirm,
    showSuccess,
    showError,
    showWarning,
    showInfo,
    confirm,
    cancel,
    close
  };
}
