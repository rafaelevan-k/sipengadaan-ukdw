import { reactive } from 'vue';

type AlertType = 'success' | 'error' | 'warning' | 'info' | 'confirm';

export interface AlertOptions {
  type: AlertType;
  title: string;
  message: string;
  confirmText?: string;
  cancelText?: string;
  persistent?: boolean;
  confirmButtonClass?: string;
  actionText?: string;
  actionUrl?: string;
  autoClose?: number;
}

interface AlertState extends AlertOptions {
  show: boolean;
  inputLabel: string;
  inputPlaceholder: string;
  inputRequired: boolean;
  inputValue: string;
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
  confirmButtonClass: '',
  actionText: '',
  actionUrl: '',
  autoClose: undefined,
  inputLabel: '',
  inputPlaceholder: '',
  inputRequired: false,
  inputValue: '',
  resolvePromise: null
});

let autoCloseTimer: ReturnType<typeof setTimeout> | null = null;

const clearAutoCloseTimer = () => {
  if (autoCloseTimer !== null) {
    clearTimeout(autoCloseTimer);
    autoCloseTimer = null;
  }
};

const scheduleAutoClose = (onClose: () => void) => {
  clearAutoCloseTimer();

  if (state.autoClose && state.autoClose > 0) {
    autoCloseTimer = setTimeout(() => {
      if (state.show) {
        onClose();
      }
    }, state.autoClose);
  }
};

export function useAlert() {
  type ConfirmOptions = Omit<AlertOptions, 'type'> & { type?: AlertType };
  type ConfirmInputOptions = ConfirmOptions & {
    inputLabel: string;
    inputPlaceholder?: string;
    inputRequired?: boolean;
    inputValue?: string;
  };
  type ConfirmInputResult = { confirmed: boolean; value: string };

  const showConfirm = (options: ConfirmOptions): Promise<boolean> => {
    return new Promise((resolve) => {
      clearAutoCloseTimer();
      state.title = options.title;
      state.message = options.message;
      state.type = options.type || 'confirm';
      state.confirmText = options.confirmText || 'Ya';
      state.cancelText = options.cancelText || 'Batalkan';
      state.persistent = options.persistent ?? true;
      state.confirmButtonClass = options.confirmButtonClass || '';
      state.actionText = '';
      state.actionUrl = '';
      state.autoClose = undefined;
      state.inputLabel = '';
      state.inputPlaceholder = '';
      state.inputRequired = false;
      state.inputValue = '';
      state.resolvePromise = resolve;
      state.show = true;
    });
  };

  const showConfirmInput = (options: ConfirmInputOptions): Promise<ConfirmInputResult> => {
    return new Promise((resolve) => {
      clearAutoCloseTimer();
      state.title = options.title;
      state.message = options.message;
      state.type = options.type || 'confirm';
      state.confirmText = options.confirmText || 'Ya';
      state.cancelText = options.cancelText || 'Batalkan';
      state.persistent = options.persistent ?? true;
      state.confirmButtonClass = options.confirmButtonClass || '';
      state.actionText = '';
      state.actionUrl = '';
      state.autoClose = undefined;
      state.inputLabel = options.inputLabel;
      state.inputPlaceholder = options.inputPlaceholder || '';
      state.inputRequired = options.inputRequired ?? true;
      state.inputValue = options.inputValue || '';
      state.resolvePromise = (confirmed) => resolve({
        confirmed,
        value: confirmed ? state.inputValue.trim() : '',
      });
      state.show = true;
    });
  };

  const showAlert = (
    title: string,
    message: string,
    type: AlertType,
    options: Pick<AlertOptions, 'actionText' | 'actionUrl' | 'autoClose'> = {},
  ) => {
    return new Promise<boolean>((resolve) => {
      clearAutoCloseTimer();
      state.title = title;
      state.message = message;
      state.type = type;
      state.confirmText = 'Tutup';
      state.persistent = false;
      state.confirmButtonClass = '';
      state.actionText = options.actionText || '';
      state.actionUrl = options.actionUrl || '';
      state.autoClose = options.autoClose;
      state.inputLabel = '';
      state.inputPlaceholder = '';
      state.inputRequired = false;
      state.inputValue = '';
      state.resolvePromise = resolve;
      state.show = true;
      scheduleAutoClose(cancel);
    });
  };

  type AlertDisplayOptions = Pick<AlertOptions, 'actionText' | 'actionUrl' | 'autoClose'>;

  const showSuccess = (title: string, message: string, options: AlertDisplayOptions = {}) =>
    showAlert(title, message, 'success', options);
  const showError = (title: string, message: string, options: AlertDisplayOptions = {}) =>
    showAlert(title, message, 'error', options);
  const showWarning = (title: string, message: string, options: AlertDisplayOptions = {}) =>
    showAlert(title, message, 'warning', options);
  const showInfo = (
    title: string,
    message: string,
    options: AlertDisplayOptions = {},
  ) => showAlert(title, message, 'info', options);

  const setInputValue = (value: string) => {
    state.inputValue = value;
  };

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
    clearAutoCloseTimer();
    state.show = false;
    setTimeout(() => {
      state.resolvePromise = null;
    }, 300);
  };

  return {
    state,
    showConfirm,
    showConfirmInput,
    showSuccess,
    showError,
    showWarning,
    showInfo,
    setInputValue,
    confirm,
    cancel,
    close
  };
}
