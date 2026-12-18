import { reactive } from 'vue';

export interface ConfirmOptions {
    title: string;
    description: string;
    confirmText?: string;
    cancelText?: string;
    variant?: 'default' | 'destructive' | 'alert';
}

interface ConfirmState {
    isOpen: boolean;
    title: string;
    description: string;
    confirmText: string;
    cancelText: string;
    variant: 'default' | 'destructive' | 'alert';
    isProcessing: boolean;
    resolve: ((value: boolean) => void) | null;
}

const state = reactive<ConfirmState>({
    isOpen: false,
    title: '',
    description: '',
    confirmText: 'Confirmar',
    cancelText: 'Cancelar',
    variant: 'default',
    isProcessing: false,
    resolve: null,
});

export function useConfirm() {
    const confirmAction = (options: ConfirmOptions): Promise<boolean> => {
        if (state.isOpen && state.resolve) {
            state.resolve(false);
            state.resolve = null;
        }

        state.title = options.title;
        state.description = options.description;
        state.confirmText = options.confirmText ?? 'Confirmar';
        state.cancelText = options.cancelText ?? 'Cancelar';
        state.variant = options.variant ?? 'default';
        state.isProcessing = false;
        state.isOpen = true;

        return new Promise<boolean>((resolve) => {
            state.resolve = resolve;
        });
    };

    const alertMessage = (title: string, description: string): Promise<boolean> => {
        return confirmAction({
            title,
            description,
            confirmText: 'Entendido',
            variant: 'alert',
        });
    };

    const handleConfirm = () => {
        if (state.isProcessing) return;
        state.isProcessing = true;
        state.isOpen = false;

        if (state.resolve) {
            const resolve = state.resolve;
            state.resolve = null;
            resolve(true);
        }
    };

    const handleCancel = () => {
        state.isOpen = false;
        state.isProcessing = false;

        if (state.resolve) {
            const resolve = state.resolve;
            state.resolve = null;
            resolve(false);
        }
    };

    return {
        state,
        confirmAction,
        alertMessage,
        handleConfirm,
        handleCancel,
    };
}