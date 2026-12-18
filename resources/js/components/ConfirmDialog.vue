<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useConfirm } from '@/composables/useConfirm';
import { AlertTriangle, HelpCircle, Info } from 'lucide-vue-next';

const { state, handleConfirm, handleCancel } = useConfirm();

const onOpenChange = (open: boolean) => {
    if (!open) {
        handleCancel();
    }
};
</script>

<template>
    <Dialog :open="state.isOpen" @update:open="onOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div
                        :class="[
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-full',
                            state.variant === 'destructive'
                                ? 'bg-destructive/15 text-destructive'
                                : state.variant === 'alert'
                                  ? 'bg-amber-500/15 text-amber-500'
                                  : 'bg-primary/15 text-primary'
                        ]"
                    >
                        <AlertTriangle v-if="state.variant === 'destructive'" class="h-5 w-5" />
                        <Info v-else-if="state.variant === 'alert'" class="h-5 w-5" />
                        <HelpCircle v-else class="h-5 w-5" />
                    </div>
                    <DialogTitle class="text-lg">{{ state.title }}</DialogTitle>
                </div>
                <DialogDescription class="pt-2 text-sm text-muted-foreground">
                    {{ state.description }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2 sm:gap-2 pt-2">
                <Button
                    v-if="state.variant !== 'alert'"
                    type="button"
                    variant="outline"
                    @click="handleCancel"
                >
                    {{ state.cancelText }}
                </Button>
                <Button
                    type="button"
                    :variant="state.variant === 'destructive' ? 'destructive' : 'default'"
                    :disabled="state.isProcessing"
                    @click="handleConfirm"
                >
                    {{ state.confirmText }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>