import * as React from "react"
import { cn } from "cn"
import { IconChevronDown } from "@tabler/icons-react"
import { Accordion as AccordionPrimitive } from "radix-ui"

function Accordion({
  className,
  ...props
}: React.ComponentProps<typeof AccordionPrimitive.Root>) {
  return (
    <AccordionPrimitive.Root
      data-slot="accordion"
      className={cn("flex w-full flex-col", className)}
      {...props}
    />
  )
}

function AccordionItem({
  className,
  ...props
}: React.ComponentProps<typeof AccordionPrimitive.Item>) {
  return (
    <AccordionPrimitive.Item
      data-slot="accordion-item"
      className={cn("not-last:border-b", className)}
      {...props}
    />
  )
}

function AccordionTrigger({
  className,
  children,
  actions,
  icon,
  ...props
}: React.ComponentProps<typeof AccordionPrimitive.Trigger> & {
  actions?: React.ReactNode
  icon?: React.ReactNode
}) {
  const titleId = React.useId()

  return (
    <AccordionPrimitive.Header
      className={cn(
        "flex items-center justify-between gap-3 py-4 text-start text-sm font-semibold",
        className
      )}
    >
      <span id={titleId} className="min-w-0">
        {children}
      </span>
      <span className="flex shrink-0 items-center gap-1">
        {actions}
        <AccordionPrimitive.Trigger
          data-slot="accordion-trigger"
          aria-labelledby={titleId}
          className="group/accordion-trigger flex size-8 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors outline-none hover:bg-gray-alpha-100 hover:text-foreground focus-visible:focus-ring disabled:pointer-events-none disabled:opacity-50 aria-expanded:text-foreground"
          {...props}
        >
          {icon ?? (
            <IconChevronDown className="pointer-events-none size-4 shrink-0 transition-transform duration-200 group-aria-expanded/accordion-trigger:rotate-180" />
          )}
        </AccordionPrimitive.Trigger>
      </span>
    </AccordionPrimitive.Header>
  )
}

function AccordionContent({
  className,
  children,
  ...props
}: React.ComponentProps<typeof AccordionPrimitive.Content>) {
  return (
    <AccordionPrimitive.Content
      data-slot="accordion-content"
      className="text-sm"
      {...props}
    >
      <div className={cn("pt-0 pb-4", className)}>{children}</div>
    </AccordionPrimitive.Content>
  )
}

export { Accordion, AccordionItem, AccordionTrigger, AccordionContent }
