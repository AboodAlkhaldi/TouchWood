import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"
import { cn } from "cn"
import { Slot } from "radix-ui"

const buttonVariants = cva(
  "group/button inline-flex shrink-0 items-center justify-center rounded-md text-button whitespace-nowrap transition-[color,background-color,box-shadow,translate] outline-none select-none focus-visible:focus-ring aria-invalid:shadow-[0_0_0_1px_var(--red-800)] disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-700 disabled:shadow-border [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4",
  {
    variants: {
      variant: {
        default:
          "bg-primary text-primary-foreground hover:bg-primary-hover motion-safe:not-disabled:hover:-translate-y-px aria-expanded:bg-primary-hover",
        outline:
          "bg-background text-foreground shadow-border transition-[color,background-color,box-shadow] hover:bg-gray-alpha-200 hover:text-primary hover:shadow-[0_0_0_1px_var(--gray-alpha-500)] aria-expanded:bg-gray-alpha-300 aria-expanded:shadow-[0_0_0_1px_var(--gray-alpha-500)]",
        ink: "bg-gray-1000 text-background hover:bg-gray-1000/85 motion-safe:not-disabled:hover:-translate-y-px aria-expanded:bg-gray-1000/85",
        secondary:
          "bg-secondary text-secondary-foreground hover:bg-gray-300 hover:text-primary aria-expanded:bg-gray-300",
        ghost:
          "text-foreground hover:bg-gray-alpha-200 hover:text-primary aria-expanded:bg-gray-alpha-300 disabled:bg-transparent disabled:shadow-none",
        destructive:
          "bg-red-700 text-white hover:bg-red-800 motion-safe:not-disabled:hover:-translate-y-px aria-expanded:bg-red-800",
        link: "link min-w-0 font-semibold disabled:bg-transparent disabled:shadow-none",
        dashed:
          "rounded-sm underline decoration-gray-alpha-700 decoration-dashed decoration-1 underline-offset-4 hover:bg-gray-alpha-200 hover:decoration-current aria-expanded:bg-gray-alpha-300 aria-expanded:decoration-current disabled:bg-transparent disabled:no-underline disabled:shadow-none [&_svg]:text-muted-foreground [&_svg]:transition-transform aria-expanded:[&_svg]:rotate-180",
      },
      size: {
        default:
          "h-control min-w-28 has-[>svg:only-child]:min-w-0 gap-1.5 px-4 has-data-[icon=inline-end]:pe-3.5 has-data-[icon=inline-start]:ps-3.5",
        xs: "h-6 gap-1 rounded-sm px-1.5 text-button-12 has-data-[icon=inline-end]:pe-1 has-data-[icon=inline-start]:ps-1 [&_svg:not([class*='size-'])]:size-4",
        sm: "h-control-sm gap-1 px-3 has-data-[icon=inline-end]:pe-2.5 has-data-[icon=inline-start]:ps-2.5",
        lg: "h-[calc(var(--control-height)+0.25rem)] min-w-28 has-[>svg:only-child]:min-w-0 gap-1.5 px-5 has-data-[icon=inline-end]:pe-4 has-data-[icon=inline-start]:ps-4",
        icon: "size-control",
        "icon-xs": "size-6 rounded-sm [&_svg:not([class*='size-'])]:size-4",
        "icon-sm": "size-control-sm",
        "icon-lg": "size-[calc(var(--control-height)+0.25rem)]",
      },
    },
    compoundVariants: [
      { variant: "link", class: "min-w-0" },
      { variant: "dashed", class: "-mx-1 -my-0.5 h-auto min-w-0 px-1 py-0.5" },
    ],
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  }
)

function Button({
  className,
  variant = "default",
  size = "default",
  asChild = false,
  ...props
}: React.ComponentProps<"button"> &
  VariantProps<typeof buttonVariants> & {
    asChild?: boolean
  }) {
  const Comp = asChild ? Slot.Root : "button"

  return (
    <Comp
      data-slot="button"
      data-variant={variant}
      data-size={size}
      className={cn(buttonVariants({ variant, size, className }))}
      {...props}
    />
  )
}

export { Button, buttonVariants }
