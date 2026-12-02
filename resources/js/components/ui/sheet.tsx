"use client"

import * as React from "react"
import { cn } from "cn"
import { useTranslator } from "@/lib/t"
import { IconX } from '@tabler/icons-react';
import { Dialog as SheetPrimitive } from "radix-ui"

import { Button } from "@/components/ui/button"

const sheetSizes = {
  sm: "w-full sm:w-120",
  md: "w-full md:w-192",
  lg: "w-full md:w-192 lg:w-240",
}

function Sheet({ ...props }: React.ComponentProps<typeof SheetPrimitive.Root>) {
  return <SheetPrimitive.Root data-slot="sheet" {...props} />
}

function SheetTrigger({
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Trigger>) {
  return <SheetPrimitive.Trigger data-slot="sheet-trigger" {...props} />
}

function SheetClose({
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Close>) {
  return <SheetPrimitive.Close data-slot="sheet-close" {...props} />
}

function SheetPortal({
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Portal>) {
  return <SheetPrimitive.Portal data-slot="sheet-portal" {...props} />
}

function SheetOverlay({
  className,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Overlay>) {
  return (
    <SheetPrimitive.Overlay
      data-slot="sheet-overlay"
      className={cn(
        "fixed inset-0 z-50 bg-backdrop data-[state=closed]:animate-backdrop-out data-[state=open]:animate-backdrop-in",
        className
      )}
      {...props}
    />
  )
}

function SheetContent({
  className,
  children,
  side = "right",
  size,
  edge = false,
  showCloseButton = true,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Content> & {
  side?: "top" | "right" | "bottom" | "left"
  size?: keyof typeof sheetSizes
  edge?: boolean
  showCloseButton?: boolean
}) {
  const beside = side === "right" || side === "left"
  const floating = beside && !edge

  const t = useTranslator()

  return (
    <SheetPortal>
      <SheetOverlay />
      <SheetPrimitive.Content
        data-slot="sheet-content"
        data-side={side}
        className={cn(
          "fixed z-50 flex flex-col gap-4 bg-popover bg-clip-padding text-sm text-popover-foreground shadow-modal outline-none",
          floating &&
            "inset-y-2.5 w-sm max-w-[calc(100%-1.25rem)] rounded-2xl data-[state=closed]:animate-sheet-side-out data-[state=open]:animate-sheet-side-in",
          floating && side === "right" && "end-2.5 [--sheet-exit:10%_0] rtl:[--sheet-exit:-10%_0]",
          floating && side === "left" && "start-2.5 [--sheet-exit:-10%_0] rtl:[--sheet-exit:10%_0]",
          // Opens on a transition from @starting-style; closing needs a keyframe animation, which Radix waits for before unmounting.
          beside && edge &&
            "inset-y-0 w-sm max-w-full rounded-none transition-transform duration-250 ease-sheet motion-reduce:transition-none data-[state=closed]:animate-sheet-side-out",
          beside && edge && side === "right" && "end-0 starting:translate-x-full rtl:starting:-translate-x-full [--sheet-exit:100%_0] rtl:[--sheet-exit:-100%_0]",
          beside && edge && side === "left" && "start-0 starting:-translate-x-full rtl:starting:translate-x-full [--sheet-exit:-100%_0] rtl:[--sheet-exit:100%_0]",
          beside && size !== undefined && sheetSizes[size],
          side === "top" &&
            "inset-x-0 top-0 h-auto border-b [--sheet-exit:0_-10%] data-[state=closed]:animate-sheet-side-out data-[state=open]:animate-sheet-side-in",
          side === "bottom" &&
            "inset-x-0 bottom-0 max-h-[90dvh] rounded-t-2xl data-[state=closed]:animate-sheet-out data-[state=open]:animate-sheet-in",
          className
        )}
        {...props}
      >
        {children}
        {showCloseButton && (
          <SheetPrimitive.Close asChild>
            <Button variant="ghost" size="icon-sm" className="absolute top-4 end-4">
              <IconX />
              <span className="sr-only">{t("ui.close")}</span>
            </Button>
          </SheetPrimitive.Close>
        )}
      </SheetPrimitive.Content>
    </SheetPortal>
  )
}

function SheetHeader({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-header"
      className={cn("flex flex-col gap-1.5 p-4", className)}
      {...props}
    />
  )
}

function SheetFooter({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="sheet-footer"
      className={cn("mt-auto flex flex-col gap-2 p-4", className)}
      {...props}
    />
  )
}

function SheetTitle({
  className,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Title>) {
  return (
    <SheetPrimitive.Title
      data-slot="sheet-title"
      className={cn("text-heading-16 text-foreground", className)}
      {...props}
    />
  )
}

function SheetDescription({
  className,
  ...props
}: React.ComponentProps<typeof SheetPrimitive.Description>) {
  return (
    <SheetPrimitive.Description
      data-slot="sheet-description"
      className={cn("text-sm text-muted-foreground", className)}
      {...props}
    />
  )
}

export {
  Sheet,
  SheetTrigger,
  SheetClose,
  SheetContent,
  SheetHeader,
  SheetFooter,
  SheetTitle,
  SheetDescription,
}
