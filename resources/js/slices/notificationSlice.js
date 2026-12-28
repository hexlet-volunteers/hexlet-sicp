// @ts-check

import { createSlice } from '@reduxjs/toolkit'
import { handleNewCheckResult } from './checkResultSlice'

const slice = createSlice({
  name: 'notification',
  initialState: {
    show: false,
    style: 'success',
    content: null,
    link: null,
  },
  reducers: {
    showNotification(state, { payload: { content, style, link = null } }) {
      state.show = true
      state.content = content
      state.style = style
      state.link = link
    },
    hideNotification(state) {
      state.show = false
    },
  },
  extraReducers: (builder) => {
    builder
      .addCase(handleNewCheckResult, (state) => {
        state.show = false
      })
  },
})

export const { showNotification, hideNotification } = slice.actions

export default slice.reducer
