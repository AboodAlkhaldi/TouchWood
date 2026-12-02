import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"
import { cn } from "cn"
import {
  IconAlertCircle,
  IconAlertTriangle,
  IconCircleCheck,
  IconInfoCircle,
} from "@tabler/icons-react"

const alertVariants = cva(
  "relative flex w-full flex-wrap items-center gap-x-4 gap-y-2 rounded-md border px-3 py-2.5 text-start text-sm",
  {
    variants: {
      variant: {
        default: "border-gray-alpha-400 bg-background text-foreground",
        info: "border-blue-400 bg-blue-100 text-blue-900 **:data-[slot=alert-description]:text-current",
        warning:
          "border-orange-400 bg-orange-100 text-orange-900 **:data-[slot=alert-description]:text-current",
        destructive:
          "border-red-400 bg-red-100 text-red-900 **:data-[slot=alert-description]:text-current",
        success:
          "border-green-400 bg-green-100 text-green-900 **:data-[slot=alert-description]:text-current",
      },
    },
    defaultVariants: {
      variant: "default",
    },
  }
)

type AlertVariant = NonNullable<VariantProps<typeof alertVariants>["variant"]>

const ICONS: Record<AlertVariant, React.ComponentType<{ className?: string }>> = {
  default: IconInfoCircle,
  info: IconInfoCircle,
  warning: IconAlertTriangle,
  destructive: IconAlertCircle,
  success: IconCircleCheck,
}

function Alert({
  className,
  variant,
  icon,
  action,
  children,
  ...props
}: React.ComponentProps<"div"> &
  VariantProps<typeof alertVariants> & {
    icon?: React.ComponentType<{ className?: string }>
    action?: React.ReactNode
  }) {
  const Icon = icon ?? ICONS[variant ?? "default"]

  return (
    <div
      data-slot="alert"
      role="alert"
      className={cn(alertVariants({ variant }), className)}
      {...props}
    >
      <div className="flex min-w-0 grow basis-64 items-start gap-2">
        <Icon aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
        <div className="grid min-w-0 flex-1 gap-0.5">{children}</div>
      </div>
      {action === undefined ? null : <AlertAction>{action}</AlertAction>}
    </div>
  )
}

function AlertTitle({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-title"
      className={cn("font-semibold [&_a]:hover:text-foreground", className)}
      {...props}
    />
  )
}

function AlertDescription({
  className,
  ...props
}: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-description"
      className={cn(
        "text-sm text-balance text-muted-foreground md:text-pretty [&_a]:hover:text-foreground [&_p:not(:last-child)]:mb-4",
        className
      )}
      {...props}
    />
  )
}

function AlertAction({ className, ...props }: React.ComponentProps<"div">) {
  return (
    <div
      data-slot="alert-action"
      className={cn(
        "ms-auto flex shrink-0 flex-wrap items-center gap-2",
        className
      )}
      {...props}
    />
  )
}

export { Alert, AlertTitle, AlertDescription, AlertAction, alertVariants }
