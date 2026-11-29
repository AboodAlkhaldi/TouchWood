"use client"

import * as React from "react"
import { cn } from "cn"
import { Tooltip as TooltipPrimitive } from "radix-ui"

function TooltipProvider({
  delayDuration = 400,
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Provider>) {
  return (
    <TooltipPrimitive.Provider
      data-slot="tooltip-provider"
      delayDuration={delayDuration}
      {...props}
    />
  )
}

function Tooltip({
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Root>) {
  return <TooltipPrimitive.Root data-slot="tooltip" {...props} />
}

function TooltipTrigger({
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Trigger>) {
  return <TooltipPrimitive.Trigger data-slot="tooltip-trigger" {...props} />
}

function useMultiline(): [React.RefCallback<HTMLDivElement>, boolean] {
  const [multiline, setMultiline] = React.useState(false)
  const observer = React.useRef<ResizeObserver | null>(null)

  const ref = React.useCallback((node: HTMLDivElement | null) => {
    observer.current?.disconnect()
    observer.current = null

    if (node === null || typeof ResizeObserver === "undefined") {
      return
    }

    observer.current = new ResizeObserver(() => setMultiline(node.offsetHeight > 30))
    observer.current.observe(node)
  }, [])

  return [ref, multiline]
}

function TooltipContent({
  className,
  sideOffset = 6,
  collisionPadding = 8,
  children,
  ref,
  ...props
}: React.ComponentProps<typeof TooltipPrimitive.Content>) {
  const [measure, multiline] = useMultiline()

  const setRef = React.useCallback(
    (node: HTMLDivElement | null) => {
      measure(node)
      if (typeof ref === "function") {
        ref(node)
      } else if (ref) {
        ref.current = node
      }
    },
    [measure, ref]
  )

  return (
    <TooltipPrimitive.Portal>
      <TooltipPrimitive.Content
        ref={setRef}
        data-slot="tooltip-content"
        data-multiline={multiline || undefined}
        sideOffset={sideOffset}
        collisionPadding={collisionPadding}
        className={cn(
          "z-50 inline-flex w-fit max-w-64 origin-(--radix-tooltip-content-transform-origin) items-center gap-1.5 rounded-md bg-gray-1000 px-2 py-1 text-label-12 font-medium text-wrap text-background-100 shadow-tooltip data-multiline:px-2.5 data-multiline:py-1.5 has-data-[slot=kbd]:pe-1 **:data-[slot=kbd]:h-5 **:data-[slot=kbd]:bg-background-100/15 **:data-[slot=kbd]:text-current **:data-[slot=kbd]:shadow-none",
          className
        )}
        {...props}
      >
        {children}
      </TooltipPrimitive.Content>
    </TooltipPrimitive.Portal>
  )
}

export { Tooltip, TooltipTrigger, TooltipContent, TooltipProvider }
