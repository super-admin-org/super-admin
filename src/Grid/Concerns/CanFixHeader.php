<?php

namespace SuperAdmin\Admin\Grid\Concerns;

trait CanFixHeader
{
    /**
     * Keep the header row visible while the rows scroll.
     *
     * This is the default since 2.0.6; the method remains so existing code keeps
     * working, and turns the fixed header back on after disableFixedHeader().
     *
     * @return $this
     */
    public function fixHeader()
    {
        return $this->disableFixedHeader(false);
    }
}
