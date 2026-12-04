import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"
import { cn } from "cn"
import { Slot } from "radix-ui"

const badgeVariants = cva(
  "group/badge inline-flex h-5 w-fit shrink-0 items-center justify-center gap-1 overflow-hidden rounded-full px-2.5 text-label-11 font-semibold whitespace-nowrap focus-visible:focus-ring has-data-[icon=inline-end]:pe-2 has-data-[icon=inline-start]:ps-2 [&>svg]:pointer-events-none [&>svg]:size-3.5!",
  {
    variants: {
      variant: {
        default: "bg-navy-100 text-navy-900",
        secondary: "bg-gray-100 text-gray-900",
        destructive: "bg-red-100 text-red-900",
        success: "bg-green-100 text-green-900",
        warning: "bg-orange-100 text-orange-900",
        info: "bg-blue-100 text-blue-900",
        outline: "rounded-md bg-gray-alpha-100 text-gray-900",
        ghost: "hover:bg-gray-alpha-200 hover:text-primary",
        link: "link",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  }
)

function Badge({
  className,
  variant = "default",
  asChild = false,
  ...props
}: React.ComponentProps<"span"> &
  VariantProps<typeof badgeVariants> & { asChild?: boolean }) {
  const Comp = asChild ? Slot.Root : "span"

  return (
    <Comp
      data-slot="badge"
      data-variant={variant}
      className={cn(badgeVariants({ variant }), className)}
      {...props}
    />
  )
}

export { Badge, badgeVariants }
