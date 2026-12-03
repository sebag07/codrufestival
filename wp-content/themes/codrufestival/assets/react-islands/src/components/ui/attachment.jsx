import * as React from 'react';

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

// Ported by hand from shadcn/ui's Attachment, which requires Tailwind v4 and is
// not in this project's registry style. The API matches upstream, without the
// sizes, vertical orientation, image media and AttachmentGroup we don't use.
// https://ui.shadcn.com/docs/components/base/attachment

const Attachment = React.forwardRef(({ className, state = 'done', ...props }, ref) => (
  <div
    ref={ref}
    data-slot="attachment"
    data-state={state}
    className={cn(
      'group/attachment relative flex w-fit min-w-40 max-w-full shrink-0 items-center gap-2 rounded-xl border bg-card p-2 text-sm text-card-foreground transition-colors focus-within:ring-1 focus-within:ring-ring/50 data-[state=idle]:border-dashed',
      className,
    )}
    {...props}
  />
));
Attachment.displayName = 'Attachment';

const AttachmentMedia = React.forwardRef(({ className, ...props }, ref) => (
  <div
    ref={ref}
    data-slot="attachment-media"
    className={cn(
      'relative flex aspect-square w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-foreground group-data-[state=error]/attachment:bg-destructive/10 group-data-[state=error]/attachment:text-destructive [&_svg]:pointer-events-none [&_svg]:size-4',
      className,
    )}
    {...props}
  />
));
AttachmentMedia.displayName = 'AttachmentMedia';

const AttachmentContent = React.forwardRef(({ className, ...props }, ref) => (
  <div
    ref={ref}
    data-slot="attachment-content"
    className={cn('min-w-0 max-w-full flex-1 leading-tight', className)}
    {...props}
  />
));
AttachmentContent.displayName = 'AttachmentContent';

const AttachmentTitle = React.forwardRef(({ className, ...props }, ref) => (
  <span
    ref={ref}
    data-slot="attachment-title"
    className={cn(
      'block min-w-0 max-w-full truncate font-medium group-data-[state=processing]/attachment:animate-pulse group-data-[state=uploading]/attachment:animate-pulse',
      className,
    )}
    {...props}
  />
));
AttachmentTitle.displayName = 'AttachmentTitle';

const AttachmentDescription = React.forwardRef(({ className, ...props }, ref) => (
  <span
    ref={ref}
    data-slot="attachment-description"
    className={cn(
      'mt-0.5 block min-w-0 max-w-full truncate text-xs text-muted-foreground group-data-[state=error]/attachment:text-destructive',
      className,
    )}
    {...props}
  />
));
AttachmentDescription.displayName = 'AttachmentDescription';

const AttachmentActions = React.forwardRef(({ className, ...props }, ref) => (
  <div
    ref={ref}
    data-slot="attachment-actions"
    className={cn('relative z-20 flex shrink-0 items-center', className)}
    {...props}
  />
));
AttachmentActions.displayName = 'AttachmentActions';

const AttachmentAction = React.forwardRef(({ className, variant = 'ghost', size = 'icon', ...props }, ref) => (
  <Button
    ref={ref}
    type="button"
    data-slot="attachment-action"
    variant={variant}
    size={size}
    className={cn('h-7 w-7', className)}
    {...props}
  />
));
AttachmentAction.displayName = 'AttachmentAction';

const AttachmentTrigger = React.forwardRef(({ className, type = 'button', ...props }, ref) => (
  <button
    ref={ref}
    type={type}
    data-slot="attachment-trigger"
    className={cn('absolute inset-0 z-10 cursor-pointer outline-none', className)}
    {...props}
  />
));
AttachmentTrigger.displayName = 'AttachmentTrigger';

export {
  Attachment,
  AttachmentMedia,
  AttachmentContent,
  AttachmentTitle,
  AttachmentDescription,
  AttachmentActions,
  AttachmentAction,
  AttachmentTrigger,
};
