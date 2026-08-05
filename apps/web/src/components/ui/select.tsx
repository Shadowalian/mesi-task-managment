import * as React from "react";
import { createPortal } from "react-dom";
import { AnimatePresence, motion } from "framer-motion";
import { Check, ChevronDown } from "lucide-react";
import { cn } from "@/lib/utils/cn";

interface SelectContextValue {
  value: string | undefined;
  onChange: (value: string) => void;
  open: boolean;
  setOpen: (open: boolean) => void;
  triggerRef: React.RefObject<HTMLButtonElement | null>;
  labels: Map<string, React.ReactNode>;
  registerLabel: (value: string, label: React.ReactNode) => void;
}

const SelectContext = React.createContext<SelectContextValue | undefined>(undefined);

export function Select({
  value,
  onValueChange,
  children,
}: {
  value?: string;
  onValueChange: (value: string) => void;
  children: React.ReactNode;
}) {
  const [open, setOpen] = React.useState(false);
  const triggerRef = React.useRef<HTMLButtonElement>(null);
  const [labels] = React.useState(() => new Map<string, React.ReactNode>());

  const registerLabel = React.useCallback(
    (val: string, label: React.ReactNode) => {
      labels.set(val, label);
    },
    [labels]
  );

  const ctxValue = React.useMemo(
    () => ({ value, onChange: onValueChange, open, setOpen, triggerRef, labels, registerLabel }),
    [value, onValueChange, open, labels, registerLabel]
  );

  return <SelectContext.Provider value={ctxValue}>{children}</SelectContext.Provider>;
}

function useSelectContext() {
  const ctx = React.useContext(SelectContext);
  if (!ctx) throw new Error("Select components must be used within <Select>");
  return ctx;
}

export function SelectTrigger({ className, children }: { className?: string; children?: React.ReactNode }) {
  const { open, setOpen, triggerRef } = useSelectContext();
  return (
    <button
      ref={triggerRef}
      type="button"
      onClick={() => setOpen(!open)}
      className={cn(
        "flex h-10 w-full items-center justify-between gap-2 rounded-lg border border-input bg-card px-3 py-2 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
        className
      )}
    >
      {children}
      <ChevronDown className="size-4 text-muted-foreground" />
    </button>
  );
}

export function SelectValue({ placeholder }: { placeholder?: string }) {
  const { value, labels } = useSelectContext();
  const label = value ? labels.get(value) : undefined;
  return <span className={cn("truncate", !value && "text-muted-foreground")}>{label ?? value ?? placeholder}</span>;
}

export function SelectContent({ children, className }: { children: React.ReactNode; className?: string }) {
  const { open, setOpen, triggerRef } = useSelectContext();
  const contentRef = React.useRef<HTMLDivElement>(null);
  const [pos, setPos] = React.useState({ top: 0, left: 0, width: 0 });

  React.useEffect(() => {
    if (!open || !triggerRef.current) return;
    const rect = triggerRef.current.getBoundingClientRect();
    setPos({ top: rect.bottom + 6 + window.scrollY, left: rect.left + window.scrollX, width: rect.width });
  }, [open, triggerRef]);

  React.useEffect(() => {
    if (!open) return;
    const onClick = (e: MouseEvent) => {
      const target = e.target as Node;
      if (contentRef.current?.contains(target) || triggerRef.current?.contains(target)) return;
      setOpen(false);
    };
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    document.addEventListener("mousedown", onClick);
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("mousedown", onClick);
      document.removeEventListener("keydown", onKey);
    };
  }, [open, setOpen, triggerRef]);

  return createPortal(
    <AnimatePresence>
      {open && (
        <motion.div
          ref={contentRef}
          initial={{ opacity: 0, y: -4 }}
          animate={{ opacity: 1, y: 0 }}
          exit={{ opacity: 0, y: -4 }}
          transition={{ duration: 0.12 }}
          style={{ position: "absolute", top: pos.top, left: pos.left, minWidth: pos.width }}
          className={cn(
            "z-50 max-h-64 overflow-auto scrollbar-thin rounded-lg border border-border bg-card p-1.5 shadow-xl",
            className
          )}
        >
          {children}
        </motion.div>
      )}
    </AnimatePresence>,
    document.body
  );
}

export function SelectItem({ value, children, className }: { value: string; children: React.ReactNode; className?: string }) {
  const { value: selected, onChange, setOpen, registerLabel } = useSelectContext();

  React.useEffect(() => {
    registerLabel(value, children);
  }, [value, children, registerLabel]);

  const isSelected = selected === value;

  return (
    <button
      type="button"
      onClick={() => {
        onChange(value);
        setOpen(false);
      }}
      className={cn(
        "flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-2 text-left text-sm transition-colors hover:bg-muted",
        isSelected && "bg-primary/10 text-primary",
        className
      )}
    >
      {children}
      {isSelected && <Check className="size-4" />}
    </button>
  );
}
