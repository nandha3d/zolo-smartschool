import React from 'react';
import { createRoot } from 'react-dom/client';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

type IslandProps = Record<string, unknown>;
type IslandComponent = React.ComponentType<IslandProps>;

const ISLAND_REGISTRY: Record<string, IslandComponent> = {
  'ui-smoke': () => (
    <Card>
      <CardHeader>
        <div className="flex items-center justify-between gap-2">
          <CardTitle>Zolo Design System</CardTitle>
          <Badge variant="success">shadcn/ui Ready</Badge>
        </div>
        <CardDescription>Token-synchronized React + Radix New-York island.</CardDescription>
      </CardHeader>
      <CardContent className="flex flex-col gap-3">
        <Alert variant="info">
          <AlertTitle>Isolated CSS Root</AlertTitle>
          <AlertDescription>Bound to --zolo-* and --theme-color tokens.</AlertDescription>
        </Alert>
        <div className="flex items-center gap-2">
          <Button size="sm">Primary Action</Button>
          <Button size="sm" variant="outline">Secondary</Button>
        </div>
      </CardContent>
    </Card>
  ),
};

export function mountZoloIslands(): void {
  const nodes = document.querySelectorAll<HTMLElement>('[data-zolo-island]');
  nodes.forEach((node) => {
    const name = node.dataset.zoloIsland;
    if (!name || !ISLAND_REGISTRY[name]) {
      return;
    }
    let props: IslandProps = {};
    if (node.dataset.zoloProps) {
      try {
        props = JSON.parse(node.dataset.zoloProps) as IslandProps;
      } catch {
        props = {};
      }
    }
    const Component = ISLAND_REGISTRY[name];
    createRoot(node).render(
      <React.StrictMode>
        <Component {...props} />
      </React.StrictMode>,
    );
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mountZoloIslands);
} else {
  mountZoloIslands();
}
