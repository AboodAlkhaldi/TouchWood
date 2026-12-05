import * as React from "react"
import { cn } from "cn"
import { IconCheck, IconMinus } from '@tabler/icons-react';
import { Checkbox as CheckboxPrimitive } from "radix-ui"

function Checkbox({
  className,
  ...props
}: React.ComponentProps<typeof CheckboxPrimitive.Root>) {
  return (
    <CheckboxPrimitive.Root
      data-slot="checkbox"
      className={cn(
        "peer group/checkbox relative flex size-4 shrink-0 items-center justify-center rounded-sm border border-gray-alpha-700 bg-background transition-shadow outline-none after:absolute after:-inset-x-3 after:-inset-y-2 group-has-disabled/field:opacity-50 focus-visible:focus-ring disabled:cursor-not-allowed disabled:opacity-50",
        "data-[state=unchecked]:hover:border-primary data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=checked]:hover:border-primary-hover data-[state=checked]:hover:bg-primary-hover data-[state=checked]:text-primary-foreground dark:data-[state=checked]:bg-primary",
        "data-[state=indeterminate]:border-primary data-[state=indeterminate]:bg-primary data-[state=indeterminate]:text-primary-foreground",
        "aria-invalid:border-red-800 aria-invalid:shadow-error-input aria-invalid:aria-checked:border-primary",
        className
      )}
      {...props}
    >
      {/* Menu rows recolour everything inside them on focus; a fixed stroke colour, unlike currentColor, keeps the tick readable on the navy box. */}
      {/* forceMount: without it each toggle reads getComputedStyle for an exit animation the tick never has, and a select-all of hundreds of boxes forces that many style recalcs. */}
      <CheckboxPrimitive.Indicator
        forceMount
        data-slot="checkbox-indicator"
        className="grid place-content-center text-current transition-none data-[state=unchecked]:invisible"
      >
        <IconMinus className="hidden size-3 stroke-primary-foreground group-data-[state=indeterminate]/checkbox:block" strokeWidth={2.5} />
        <IconCheck className="size-3 stroke-primary-foreground group-data-[state=indeterminate]/checkbox:hidden" strokeWidth={2.5} />
      </CheckboxPrimitive.Indicator>
    </CheckboxPrimitive.Root>
  )
}

export { Checkbox }
