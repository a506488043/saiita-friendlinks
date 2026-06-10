/**
 * Saiita FriendLinks
 */
jQuery(function($){'use strict';$('.friend-icon img').each(function(){this.onerror=function(){this.style.display='none';var f=this.nextElementSibling;if(f&&f.classList.contains('friend-icon'))f.style.display='flex'}})})